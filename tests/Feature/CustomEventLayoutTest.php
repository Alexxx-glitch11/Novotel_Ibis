<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Table;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomEventLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_custom_tables_and_floorplan_scoped_to_event(): void
    {
        Storage::fake('public');

        $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $manager = User::factory()->create(['email' => 'mgr-custom@test.local', 'is_active' => true]);
        $manager->assignRole($managerRole);

        $outlet = Outlet::create([
            'name' => 'Novotel Food Exchange',
            'code' => 'novotel',
            'is_active' => true,
        ]);
        $manager->outlets()->attach($outlet->outlets_id);

        $area = Area::create([
            'outlets_id' => $outlet->outlets_id,
            'name' => 'Indoor',
            'is_active' => true,
        ]);

        $regularTable = Table::create([
            'outlets_id' => $outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'table_code' => 'REG-01',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => true,
        ]);

        $tomorrow = Carbon::now(config('reservation.timezone'))->addDay()->toDateString();

        // Manager creates event with custom layout & custom floor plan
        $resp = $this->actingAs($manager, 'manager')->post(route('manager.events.store'), [
            'outlets_id' => $outlet->outlets_id,
            'content_type' => 'event',
            'title' => 'New Year Round Table',
            'description' => 'Event tahun baru dengan denah meja custom.',
            'starts_on' => $tomorrow,
            'ends_on' => $tomorrow,
            'status' => 'published',
            'requires_table' => '1',
            'requires_menu' => '0',
            'allows_seat_booking' => '1',
            'uses_custom_layout' => '1',
            'custom_floor_plan' => UploadedFile::fake()->image('denah-event.png', 800, 600),
            'price_per_pax' => 300000,
        ]);
        $resp->assertRedirect();

        $event = OutletContent::where('title', 'New Year Round Table')->firstOrFail();
        $this->assertTrue((bool) $event->uses_custom_layout);
        $this->assertNotNull($event->custom_floor_plan_path);
        Storage::disk('public')->assertExists($event->custom_floor_plan_path);

        // Manager adds batch custom tables RT-01 - RT-03 (capacity 10 each)
        $addResp = $this->actingAs($manager, 'manager')->post(route('manager.events.custom-tables.store', $event), [
            'table_code' => 'RT-01 - RT-03',
            'capacity' => 10,
            'min_capacity' => 1,
        ]);
        $addResp->assertRedirect();

        $customTables = $event->customTables()->get();
        $this->assertCount(3, $customTables);
        $this->assertEquals(['RT-01', 'RT-02', 'RT-03'], $customTables->pluck('table_code')->all());

        // Custom tables do NOT leak into regular area tables
        $this->assertCount(1, $area->tables()->get());
        $this->assertSame('REG-01', $area->tables()->first()->table_code);

        // Availability endpoint for this event returns ONLY the 3 custom tables
        $avail = $this->getJson(route('reservasi.availability', [
            'outlet' => $outlet->code,
            'guest_count' => 2,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'event_id' => $event->outlet_contents_id,
        ]));
        $avail->assertOk();
        $avail->assertJson(['uses_custom_layout' => true]);
        $seatData = $avail->json('seat_table_data');
        $this->assertCount(3, $seatData);
        $this->assertArrayNotHasKey($regularTable->tables_id, $seatData);

        // Customer cannot book the regular table when selecting this custom-layout event
        $badHold = $this->post(route('reservasi.hold', $outlet->code), [
            'event_id' => $event->outlet_contents_id,
            'customer_name' => 'Tamu Nakal',
            'customer_phone' => '081234567890',
            'customer_email' => 'nakal@test.local',
            'adult_count' => 2,
            'children_count' => 0,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'tables_id' => $regularTable->tables_id,
            'seats_requested' => 2,
        ]);
        $badHold->assertSessionHasErrors('tables_id');

        // Customer CAN book 4 seats on custom table RT-01
        $rt01 = $customTables->firstWhere('table_code', 'RT-01');
        $goodHold = $this->post(route('reservasi.hold', $outlet->code), [
            'event_id' => $event->outlet_contents_id,
            'customer_name' => 'Tamu VIP',
            'customer_phone' => '081234567899',
            'customer_email' => 'vip@test.local',
            'adult_count' => 4,
            'children_count' => 0,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'tables_id' => $rt01->tables_id,
            'seats_requested' => 4,
        ]);
        $goodHold->assertRedirect(route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => 'review']));

        // Availability now reports 6 remaining seats on RT-01
        $availAfter = $this->getJson(route('reservasi.availability', [
            'outlet' => $outlet->code,
            'guest_count' => 2,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'event_id' => $event->outlet_contents_id,
        ]));
        $this->assertSame(6, $availAfter->json("seat_table_data.{$rt01->tables_id}"));
    }

    public function test_manager_can_toggle_table_visibility_between_public_and_event_and_seat_unit_is_event_only(): void
    {
        $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $manager = User::factory()->create(['email' => 'mgr-toggle@test.local', 'is_active' => true]);
        $manager->assignRole($managerRole);

        $outlet = Outlet::create([
            'name' => 'Novotel Food Exchange',
            'code' => 'novotel',
            'is_active' => true,
        ]);
        $manager->outlets()->attach($outlet->outlets_id);

        $area = Area::create([
            'outlets_id' => $outlet->outlets_id,
            'name' => 'Indoor',
            'is_active' => true,
        ]);

        $event = OutletContent::create([
            'outlets_id' => $outlet->outlets_id,
            'content_type' => 'event',
            'title' => 'Gala Night',
            'description' => 'Event gala.',
            'status' => 'published',
            'requires_table' => true,
            'requires_menu' => false,
            'allows_seat_booking' => true,
            'uses_custom_layout' => true,
        ]);

        // 1. Add a seat unit via Manager TableController -> forced to event_only
        $this->actingAs($manager, 'manager')->post(route('manager.tables.store'), [
            'outlets_id' => $outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'visibility' => Table::VISIBILITY_PUBLIC,
            'booking_unit' => Table::UNIT_SEAT,
            'outlet_contents_id' => $event->outlet_contents_id,
            'table_code' => 'SEAT-1',
            'capacity' => 6,
            'min_capacity' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $seatUnit = Table::where('table_code', 'SEAT-1')->firstOrFail();
        $this->assertSame(Table::VISIBILITY_EVENT_ONLY, $seatUnit->visibility);
        $this->assertSame(Table::UNIT_SEAT, $seatUnit->booking_unit);
        $this->assertCount(0, $area->tables()->get());

        // 2. Add a regular public table, toggle it to event_only, then back to public, then to both
        $this->actingAs($manager, 'manager')->post(route('manager.tables.store'), [
            'outlets_id' => $outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'visibility' => Table::VISIBILITY_PUBLIC,
            'booking_unit' => Table::UNIT_TABLE,
            'table_code' => 'M-10',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $table = Table::where('table_code', 'M-10')->firstOrFail();
        $this->assertCount(1, $area->tables()->get());

        // Public -> Event Only
        $this->actingAs($manager, 'manager')->put(route('manager.tables.update', $table), [
            'outlets_id' => $outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'visibility' => Table::VISIBILITY_EVENT_ONLY,
            'booking_unit' => Table::UNIT_TABLE,
            'outlet_contents_id' => $event->outlet_contents_id,
            'table_code' => 'M-10',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame(Table::VISIBILITY_EVENT_ONLY, $table->fresh()->visibility);
        $this->assertCount(0, $area->tables()->get());

        // Event Only -> Both (Publik & Event)
        $this->actingAs($manager, 'manager')->put(route('manager.tables.update', $table), [
            'outlets_id' => $outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'visibility' => Table::VISIBILITY_BOTH,
            'booking_unit' => Table::UNIT_TABLE,
            'outlet_contents_id' => $event->outlet_contents_id,
            'table_code' => 'M-10',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame(Table::VISIBILITY_BOTH, $table->fresh()->visibility);
        $this->assertCount(1, $area->tables()->get());
        $this->assertCount(2, $event->customTables()->get());

        // Both -> Public
        $this->actingAs($manager, 'manager')->put(route('manager.tables.update', $table), [
            'outlets_id' => $outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'visibility' => Table::VISIBILITY_PUBLIC,
            'booking_unit' => Table::UNIT_TABLE,
            'table_code' => 'M-10',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame(Table::VISIBILITY_PUBLIC, $table->fresh()->visibility);
        $this->assertNull($table->fresh()->outlet_contents_id);
        $this->assertCount(1, $area->tables()->get());
        $this->assertCount(1, $event->customTables()->get());
    }

    public function test_multi_series_and_reverse_batch_table_code_expansion(): void
    {
        // 1. Multi-series huruf di depan: A1-20, B1-20, C1-20 -> 60 kode
        $forward = Table::expandCodes('A1-20, B1-20, C1-20');
        $this->assertCount(60, $forward);
        $this->assertSame('A1', $forward[0]);
        $this->assertSame('A20', $forward[19]);
        $this->assertSame('B1', $forward[20]);
        $this->assertSame('C20', $forward[59]);

        // 2. Multi-series kebalikan (angka di depan, huruf di belakang): 1A-20, 1B-20, 1C-20 -> 60 kode
        $reverse = Table::expandCodes('1A-20, 1B-20, 1C-20');
        $this->assertCount(60, $reverse);
        $this->assertSame('1A', $reverse[0]);
        $this->assertSame('20A', $reverse[19]);
        $this->assertSame('1B', $reverse[20]);
        $this->assertSame('20C', $reverse[59]);

        // 3. Shortcut matriks 2D: A-C:1-20 dan 1-20:A-C
        $this->assertSame($forward, Table::expandCodes('A-C:1-20'));
        $this->assertSame($reverse, Table::expandCodes('1-20:A-C'));

        // 4. Pengelompokan baris & format detail kursi untuk kode kebalikan (4A, 5A)
        $this->assertSame('A', Table::rowGroupLabel('1A'));
        $this->assertSame('C', Table::rowGroupLabel('20C'));

        // 5. End-to-end tambah 60 kursi sekaligus lewat Manager TableController dalam 1 klik
        $managerRole = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        $manager = User::factory()->create(['email' => 'mgr-batch@test.local', 'is_active' => true]);
        $manager->assignRole($managerRole);

        $outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel-b', 'is_active' => true]);
        $manager->outlets()->attach($outlet->outlets_id);

        $event = OutletContent::create([
            'outlets_id' => $outlet->outlets_id,
            'content_type' => 'event',
            'title' => 'Konser Ballroom',
            'description' => 'Event besar.',
            'status' => 'published',
            'requires_table' => true,
            'requires_menu' => false,
            'allows_seat_booking' => true,
            'uses_custom_layout' => true,
        ]);

        $this->actingAs($manager, 'manager')->post(route('manager.tables.store'), [
            'outlets_id' => $outlet->outlets_id,
            'visibility' => Table::VISIBILITY_EVENT_ONLY,
            'booking_unit' => Table::UNIT_SEAT,
            'outlet_contents_id' => $event->outlet_contents_id,
            'table_code' => '1A-20, 1B-20, 1C-20',
            'capacity' => 1,
            'min_capacity' => 1,
            'is_active' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(60, Table::where('outlet_contents_id', $event->outlet_contents_id)->count());
        $this->assertTrue(Table::where('outlet_contents_id', $event->outlet_contents_id)->where('table_code', '20C')->exists());
    }
}
