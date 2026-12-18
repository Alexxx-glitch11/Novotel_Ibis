<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Table;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReservationAvailability
{
    /**
     * Largest single-table capacity currently active in active areas of the outlet.
     * Dynamically updates whenever Manager/Admin adds or edits tables.
     */
    public function maxSingleTableCapacity(int $outletId, ?int $customEventId = null): int
    {
        if ($customEventId !== null) {
            return (int) (Table::query()
                ->where('outlets_id', $outletId)
                ->where('outlet_contents_id', $customEventId)
                ->whereIn('visibility', [Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH])
                ->where('is_active', true)
                ->max('capacity') ?? 0);
        }

        return (int) (Table::query()
            ->where('outlets_id', $outletId)
            ->whereIn('visibility', [Table::VISIBILITY_PUBLIC, Table::VISIBILITY_BOTH])
            ->where('booking_unit', Table::UNIT_TABLE)
            ->where('is_active', true)
            ->whereHas('area', fn ($query) => $query->where('outlets_id', $outletId)->where('is_active', true))
            ->max('capacity') ?? 0);
    }

    /**
     * Kasir tidak boleh mengganti tempat duduk yang sudah dipilih pelanggan,
     * kecuali reservasi rombongan yang melebihi kapasitas maksimal 1 meja tunggal
     * (belum ditetapkan meja, kapasitas meja saat ini kurang, atau guest_count > maxSingle).
     */
    public function canCashierAssignTables(Reservation $reservation): bool
    {
        if (in_array($reservation->reservation_status, ['cancelled', 'completed', 'no_show', 'expired'], true)) {
            return false;
        }

        $reservation->loadMissing(['tables', 'eventContent']);

        if ($reservation->eventContent && (
            ! $reservation->eventContent->requires_table
            || $reservation->eventContent->allows_seat_booking
            || $reservation->eventContent->uses_custom_layout
        )) {
            return false;
        }

        $assignedCount = $reservation->tables->count();
        $assignedCapacity = (int) $reservation->tables->sum('capacity');
        $guestCount = (int) $reservation->guest_count;
        $maxSingle = $this->maxSingleTableCapacity((int) $reservation->outlets_id);

        if ($assignedCount === 0) {
            return true;
        }

        if ($assignedCapacity < $guestCount) {
            return true;
        }

        return $maxSingle > 0 && $guestCount > $maxSingle;
    }

    /**
     * Return active tables that can seat the party in a single table and have no
     * overlapping reservation or unexpired hold for the requested time slot.
     */
    public function availableTables(
        int $outletId,
        int $areaId,
        string $date,
        string $startTime,
        string $endTime,
        int $guestCount,
        ?int $ignoreReservationId = null,
    ): Collection {
        return $this->unoccupiedTablesQuery($outletId, $areaId, $date, $startTime, $endTime, $ignoreReservationId)
            ->where('min_capacity', '<=', $guestCount)
            ->where('capacity', '>=', $guestCount)
            ->orderBy('table_code')
            ->get();
    }

    /**
     * Return all active unoccupied tables (any capacity) for an outlet or specific area.
     */
    public function unoccupiedTables(
        int $outletId,
        ?int $areaId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreReservationId = null,
    ): Collection {
        return $this->unoccupiedTablesQuery($outletId, $areaId, $date, $startTime, $endTime, $ignoreReservationId)
            ->with('area')
            ->orderBy('areas_id')
            ->orderBy('table_code')
            ->get();
    }

    /**
     * Compute total free seat capacity for large-group bookings (subtracting already-booked
     * unassigned group reservations in the overlapping slot so overbooking is prevented).
     *
     * @return array{outlet_free_seats: int, area_free_seats: array<int, int>}
     */
    public function groupSeatCapacity(
        int $outletId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreReservationId = null,
    ): array {
        $unoccupied = $this->unoccupiedTables($outletId, null, $date, $startTime, $endTime, $ignoreReservationId);
        $totalUnoccupiedSeats = (int) $unoccupied->sum('capacity');

        $areaFreeSeats = $unoccupied
            ->groupBy('areas_id')
            ->map(fn (Collection $group): int => (int) $group->sum('capacity'))
            ->all();

        $unassignedGroupQuery = Reservation::query()
            ->where('outlets_id', $outletId)
            ->whereDate('reservation_date', $date)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->where(fn ($q) => $this->holdingStatus($q))
            ->whereDoesntHave('tables')
            ->where(function ($query): void {
                $query->whereNull('outlet_contents_id')
                    ->orWhereHas('eventContent', fn ($eventQuery) => $eventQuery->where('requires_table', true));
            });

        if ($ignoreReservationId !== null) {
            $unassignedGroupQuery->where('reservations_id', '<>', $ignoreReservationId);
        }

        $unassignedGuests = (int) $unassignedGroupQuery->sum('guest_count');

        return [
            'outlet_free_seats' => max(0, $totalUnoccupiedSeats - $unassignedGuests),
            'area_free_seats' => $areaFreeSeats,
        ];
    }

    /**
     * Automatically select (with randomization within capacity tiers) a compact set of
     * unoccupied tables whose combined capacity fits $guestCount.
     */
    public function pickTablesForGroup(
        Collection $unoccupiedTables,
        int $guestCount,
        ?int $preferredAreaId = null,
        bool $randomize = true,
    ): Collection {
        if ($unoccupiedTables->isEmpty() || $guestCount <= 0) {
            return collect();
        }

        $pools = [];
        if ($preferredAreaId !== null) {
            $areaPool = $unoccupiedTables->where('areas_id', $preferredAreaId)->values();
            if ((int) $areaPool->sum('capacity') >= $guestCount) {
                $pools[] = $areaPool;
            }
        }
        $pools[] = $unoccupiedTables->values();

        foreach ($pools as $pool) {
            if ((int) $pool->sum('capacity') < $guestCount) {
                continue;
            }

            // 1. If a single table fits, choose the smallest fitting capacity (randomized among ties).
            $singleFits = $pool->filter(fn (Table $t): bool => (int) $t->capacity >= $guestCount);
            if ($singleFits->isNotEmpty()) {
                $minCap = (int) $singleFits->min('capacity');
                $bestTier = $singleFits->filter(fn (Table $t): bool => (int) $t->capacity === $minCap)->values();

                return collect([$randomize ? $bestTier->random() : $bestTier->first()]);
            }

            // 2. Otherwise combine tables (preferring larger tables first, shuffled within each capacity tier).
            $ordered = $pool
                ->groupBy(fn (Table $t): int => (int) $t->capacity)
                ->sortKeysDesc()
                ->flatMap(fn (Collection $tier) => $randomize ? $tier->shuffle() : $tier->sortBy('table_code', SORT_NATURAL))
                ->values();

            $picked = collect();
            $remaining = $guestCount;
            $remainingPool = $ordered->values();

            while ($remaining > 0 && $remainingPool->isNotEmpty()) {
                // If any remaining single table can cover the remaining seats, pick the tightest fit.
                $tightFits = $remainingPool->filter(fn (Table $t): bool => (int) $t->capacity >= $remaining);
                if ($tightFits->isNotEmpty()) {
                    $tightCap = (int) $tightFits->min('capacity');
                    $tightTier = $tightFits->filter(fn (Table $t): bool => (int) $t->capacity === $tightCap)->values();
                    $chosen = $randomize ? $tightTier->random() : $tightTier->first();
                } else {
                    $chosen = $remainingPool->first();
                }

                $picked->push($chosen);
                $remaining -= (int) $chosen->capacity;
                $remainingPool = $remainingPool->reject(fn (Table $t): bool => $t->tables_id === $chosen->tables_id)->values();
            }

            if ((int) $picked->sum('capacity') >= $guestCount) {
                return $picked->sortBy('table_code', SORT_NATURAL)->values();
            }
        }

        return collect();
    }

    /**
     * For seat-booking events: return how many seats are still available at a specific table
     * for the given time slot. Returns 0 if the table is fully booked.
     */
    public function remainingSeatsForTable(
        int $tableId,
        int $tableCapacity,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreReservationId = null,
    ): int {
        $confirmedRows = DB::table('reservation_tables')
            ->join('reservations', 'reservations.reservations_id', '=', 'reservation_tables.reservations_id')
            ->where('reservation_tables.tables_id', $tableId)
            ->whereDate('reservations.reservation_date', $date)
            ->where('reservations.start_time', '<', $endTime)
            ->where('reservations.end_time', '>', $startTime)
            ->where(fn ($q) => $this->holdingStatus($q, 'reservations.'));

        if ($ignoreReservationId !== null) {
            $confirmedRows->where('reservations.reservations_id', '<>', $ignoreReservationId);
        }

        // Whole-table booking (booked_seats = 0) occupies the entire table capacity
        if ((clone $confirmedRows)->where('reservation_tables.booked_seats', '<=', 0)->exists()) {
            return 0;
        }

        $bookedConfirmed = (int) $confirmedRows->sum('reservation_tables.booked_seats');

        // Seats held (in-progress booking flow)
        $heldRows = DB::table('reservation_hold_items')
            ->join('reservation_holds', 'reservation_holds.reservation_holds_id', '=', 'reservation_hold_items.reservation_holds_id')
            ->where('reservation_hold_items.tables_id', $tableId)
            ->whereDate('reservation_holds.reservation_date', $date)
            ->where('reservation_holds.status', 'active')
            ->where('reservation_holds.expires_at', '>', now())
            ->where('reservation_holds.start_time', '<', $endTime)
            ->where('reservation_holds.end_time', '>', $startTime);

        if ((clone $heldRows)->where('reservation_hold_items.booked_seats', '<=', 0)->exists()) {
            return 0;
        }

        $bookedHeld = (int) $heldRows->sum('reservation_hold_items.booked_seats');

        return max(0, $tableCapacity - $bookedConfirmed - $bookedHeld);
    }

    /**
     * For seat-booking events: return all active tables with remaining seat counts > 0 for the slot.
     * Returns a Collection of Table models with virtual attribute `remaining_seats`.
     */
    public function tablesWithSeatAvailability(
        int $outletId,
        ?int $areaId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreReservationId = null,
        ?int $customEventId = null,
        bool $includeFull = false,
    ): \Illuminate\Support\Collection {
        if ($customEventId !== null) {
            $tables = Table::query()
                ->where('outlets_id', $outletId)
                ->where('outlet_contents_id', $customEventId)
                ->whereIn('visibility', [Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH])
                ->where('is_active', true)
                ->orderBy('table_code')
                ->get();
        } else {
            $tables = Table::query()
                ->where('outlets_id', $outletId)
                ->whereIn('visibility', [Table::VISIBILITY_PUBLIC, Table::VISIBILITY_BOTH])
                ->where('booking_unit', Table::UNIT_TABLE)
                ->whereHas('area', fn ($q) => $q->where('outlets_id', $outletId)->where('is_active', true))
                ->where('is_active', true)
                ->with('area')
                ->when($areaId !== null, fn ($q) => $q->where('areas_id', $areaId))
                ->orderBy('areas_id')
                ->orderBy('table_code')
                ->get();
        }

        $mapped = $tables->map(function (Table $table) use ($date, $startTime, $endTime, $ignoreReservationId): Table {
            $remaining = $this->remainingSeatsForTable(
                (int) $table->tables_id,
                (int) $table->capacity,
                $date,
                $startTime,
                $endTime,
                $ignoreReservationId,
            );
            $table->setAttribute('remaining_seats', $remaining);

            return $table;
        });

        return $includeFull
            ? $mapped->values()
            : $mapped->filter(fn (Table $t) => (int) $t->remaining_seats > 0)->values();
    }

    /**
     * For custom-layout events (whole-table booking): return active custom tables
     * belonging to the event that fit $guestCount and are unoccupied in the slot.
     */
    public function availableCustomEventTables(
        int $outletId,
        int $eventId,
        string $date,
        string $startTime,
        string $endTime,
        int $guestCount,
        ?int $ignoreReservationId = null,
    ): Collection {
        $reservedTableIds = $this->reservedTableIdsQuery($date, $startTime, $endTime, $ignoreReservationId);
        $heldTableIds = $this->heldTableIdsQuery($date, $startTime, $endTime);

        return Table::query()
            ->where('outlets_id', $outletId)
            ->where('outlet_contents_id', $eventId)
            ->whereIn('visibility', [Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH])
            ->where('is_active', true)
            ->where('min_capacity', '<=', $guestCount)
            ->where('capacity', '>=', $guestCount)
            ->whereNotIn('tables_id', $reservedTableIds)
            ->whereNotIn('tables_id', $heldTableIds)
            ->orderBy('table_code')
            ->get();
    }

    /**
     * Memastikan seluruh meja/kursi yang terikat pada reservasi masih aktif dan tidak
     * diambil reservasi/hold lain yang bertabrakan (mendukung meja reguler, multi-meja grup,
     * kursi event, maupun meja khusus event tanpa area).
     */
    public function areReservationTablesStillAvailable(Reservation $reservation): bool
    {
        $attachedTables = $reservation->tables()->get();
        if ($attachedTables->isEmpty()) {
            $reservation->loadMissing('eventContent');
            if ($reservation->eventContent && ! $reservation->eventContent->requires_table) {
                return true;
            }
            $groupCap = $this->groupSeatCapacity(
                (int) $reservation->outlets_id,
                $reservation->reservation_date->toDateString(),
                (string) $reservation->start_time,
                (string) $reservation->end_time,
                (int) $reservation->reservations_id,
            );

            return $groupCap['outlet_free_seats'] >= (int) $reservation->guest_count;
        }

        $tableIds = $attachedTables->pluck('tables_id')->map(fn ($id) => (int) $id)->all();
        $lockedTables = Table::query()
            ->whereIn('tables_id', $tableIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('tables_id');

        $date = $reservation->reservation_date->toDateString();
        $startTime = (string) $reservation->start_time;
        $endTime = (string) $reservation->end_time;
        $ignoreId = (int) $reservation->reservations_id;

        foreach ($attachedTables as $attached) {
            $tableId = (int) $attached->tables_id;
            $locked = $lockedTables->get($tableId);
            if (! $locked || ! $locked->is_active || (int) $locked->outlets_id !== (int) $reservation->outlets_id) {
                return false;
            }

            $bookedSeats = (int) ($attached->pivot->booked_seats ?? 0);
            if ($bookedSeats > 0) {
                $remaining = $this->remainingSeatsForTable(
                    $tableId,
                    (int) $locked->capacity,
                    $date,
                    $startTime,
                    $endTime,
                    $ignoreId,
                );
                if ($remaining < $bookedSeats) {
                    return false;
                }
                continue;
            }

            $takenByOtherReservation = $this->reservedTableIdsQuery($date, $startTime, $endTime, $ignoreId)
                ->where('reservation_tables.tables_id', $tableId)
                ->exists();
            $takenByHold = $this->heldTableIdsQuery($date, $startTime, $endTime)
                ->where('reservation_hold_items.tables_id', $tableId)
                ->exists();

            if ($takenByOtherReservation || $takenByHold) {
                return false;
            }
        }

        return true;
    }

    private function unoccupiedTablesQuery(
        int $outletId,
        ?int $areaId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreReservationId = null,
    ) {
        $reservedTableIds = $this->reservedTableIdsQuery($date, $startTime, $endTime, $ignoreReservationId);
        $heldTableIds = $this->heldTableIdsQuery($date, $startTime, $endTime);

        $query = Table::query()
            ->where('outlets_id', $outletId)
            ->whereIn('visibility', [Table::VISIBILITY_PUBLIC, Table::VISIBILITY_BOTH])
            ->where('booking_unit', Table::UNIT_TABLE)
            ->whereHas('area', fn ($q) => $q->where('outlets_id', $outletId)->where('is_active', true))
            ->where('is_active', true)
            ->whereNotIn('tables_id', $reservedTableIds)
            ->whereNotIn('tables_id', $heldTableIds);

        if ($areaId !== null) {
            $query->where('areas_id', $areaId);
        }

        return $query;
    }

    private function reservedTableIdsQuery(
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreReservationId = null,
    ): QueryBuilder {
        $query = DB::table('reservation_tables')
            ->join('reservations', 'reservations.reservations_id', '=', 'reservation_tables.reservations_id')
            ->whereDate('reservations.reservation_date', $date)
            ->where('reservations.start_time', '<', $endTime)
            ->where('reservations.end_time', '>', $startTime);

        if ($ignoreReservationId !== null) {
            $query->where('reservations.reservations_id', '<>', $ignoreReservationId);
        }

        return $query
            ->where(fn ($q) => $this->holdingStatus($q, 'reservations.'))
            ->select('reservation_tables.tables_id');
    }

    /**
     * Reservasi yang masih menahan meja: sudah terkonfirmasi/berjalan, atau menunggu pembayaran
     * dan belum melewati batas waktu (3 jam kirim bukti / 2 hari menunggu verifikasi finance).
     */
    private function holdingStatus($query, string $prefix = ''): void
    {
        $query->where(function ($q) use ($prefix): void {
            $q->whereIn($prefix . 'reservation_status', ['confirmed', 'partially_arrived', 'checked_in'])
                ->orWhere(function ($p) use ($prefix): void {
                    $p->where($prefix . 'reservation_status', 'pending_payment')
                        ->where(function ($d) use ($prefix): void {
                            $d->whereNull($prefix . 'payment_due_at')
                                ->orWhere($prefix . 'payment_due_at', '>', now());
                        });
                });
        });
    }

    private function heldTableIdsQuery(string $date, string $startTime, string $endTime): QueryBuilder
    {
        return DB::table('reservation_hold_items')
            ->join('reservation_holds', 'reservation_holds.reservation_holds_id', '=', 'reservation_hold_items.reservation_holds_id')
            ->whereDate('reservation_holds.reservation_date', $date)
            ->where('reservation_holds.status', 'active')
            ->where('reservation_holds.expires_at', '>', now())
            ->where('reservation_holds.start_time', '<', $endTime)
            ->where('reservation_holds.end_time', '>', $startTime)
            ->select('reservation_hold_items.tables_id');
    }
}
