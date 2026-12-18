<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\User;
use App\Services\ReservationAvailability;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeatBookingEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_enable_seat_booking_and_multiple_customers_share_one_table(): void
    {
        $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $manager = User::factory()->create(['email' => 'manager-seat@test.local', 'is_active' => true]);
        $manager->assignRole($managerRole);

        $outlet = Outlet::create([
            'name' => 'Novotel Food Exchange',
            'code' => 'novotel',
            'is_active' => true,
        ]);
        $manager->outlets()->attach($outlet->outlets_id);

        $area = Area::create([
            'outlets_id' => $outlet->outlets_id,
            'name' => 'Ballroom',
            'is_active' => true,
        ]);

        $tomorrow = Carbon::now(config('reservation.timezone'))->addDay()->toDateString();

        // Manager creates a custom-layout event and adds a shared seat unit (RT-01, capacity 8)
        $response = $this->actingAs($manager, 'manager')->post(route('manager.events.store'), [
            'outlets_id' => $outlet->outlets_id,
            'content_type' => 'event',
            'title' => 'Gala Dinner Round Table',
            'description' => 'Acara makan malam meja bundar.',
            'starts_on' => $tomorrow,
            'ends_on' => $tomorrow,
            'status' => 'published',
            'requires_table' => '1',
            'requires_menu' => '0',
            'uses_custom_layout' => '1',
            'price_per_pax' => 250000,
        ]);

        $response->assertRedirect();
        $event = OutletContent::where('title', 'Gala Dinner Round Table')->first();
        $this->assertNotNull($event);
        $this->assertTrue((bool) $event->uses_custom_layout);

        $this->actingAs($manager, 'manager')->post(route('manager.events.custom-tables.store', $event), [
            'table_code' => 'RT-01',
            'booking_unit' => Table::UNIT_SEAT,
            'capacity' => 8,
            'min_capacity' => 1,
        ])->assertRedirect();

        $event->refresh();
        $this->assertTrue((bool) $event->allows_seat_booking);
        $table = $event->customTables()->where('table_code', 'RT-01')->firstOrFail();

        // Availability endpoint reports 8 remaining seats initially
        $avail1 = $this->getJson(route('reservasi.availability', [
            'outlet' => $outlet->code,
            'guest_count' => 3,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'event_id' => $event->outlet_contents_id,
        ]));
        $avail1->assertOk();
        $this->assertSame(8, $avail1->json("seat_table_data.{$table->tables_id}"));

        // Confirmed reservation #1 takes 3 seats on RT-01
        $rsv1 = Reservation::create([
            'reservation_code' => 'RSV-SEAT-001',
            'outlets_id' => $outlet->outlets_id,
            'outlet_contents_id' => $event->outlet_contents_id,
            'customer_name' => 'Tamu A',
            'customer_phone' => '081234567890',
            'customer_email' => 'tamua@test.local',
            'guest_count' => 3,
            'adult_count' => 3,
            'children_count' => 0,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'confirmed',
            'payment_status' => 'paid',
        ]);
        $rsv1->tables()->attach($table->tables_id, ['booked_seats' => 3]);

        // Remaining seats should now be 5
        $availability = app(ReservationAvailability::class);
        $this->assertSame(5, $availability->remainingSeatsForTable(
            (int) $table->tables_id,
            (int) $table->capacity,
            $tomorrow,
            '19:00:00',
            '21:00:00',
        ));

        // Customer B holds 4 seats at the same table RT-01 -> succeeds (5 >= 4)
        $holdResp = $this->post(route('reservasi.hold', $outlet->code), [
            'event_id' => $event->outlet_contents_id,
            'customer_name' => 'Tamu B',
            'customer_phone' => '081234567891',
            'customer_email' => 'tamub@test.local',
            'adult_count' => 4,
            'children_count' => 0,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'tables_id' => $table->tables_id,
            'seats_requested' => 4,
        ]);
        $holdResp->assertRedirect(route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => 'review']));

        // Remaining seats should now be 1 (8 - 3 confirmed - 4 held)
        $this->assertSame(1, $availability->remainingSeatsForTable(
            (int) $table->tables_id,
            (int) $table->capacity,
            $tomorrow,
            '19:00:00',
            '21:00:00',
        ));

        // Customer C tries to hold 2 seats in a new session -> rejected because only 1 seat remains
        $this->flushSession();
        $overResp = $this->post(route('reservasi.hold', $outlet->code), [
            'event_id' => $event->outlet_contents_id,
            'customer_name' => 'Tamu C',
            'customer_phone' => '081234567892',
            'customer_email' => 'tamuc@test.local',
            'adult_count' => 2,
            'children_count' => 0,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'tables_id' => $table->tables_id,
            'seats_requested' => 2,
        ]);
        $overResp->assertSessionHasErrors('seats_requested');
    }
}
