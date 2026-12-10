<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add allows_seat_booking flag to outlet_contents (events)
        Schema::table('outlet_contents', function (Blueprint $table) {
            $table->boolean('allows_seat_booking')->default(false)->after('price_per_pax');
        });

        // Add booked_seats to reservation_tables pivot (how many seats this reservation occupies)
        Schema::table('reservation_tables', function (Blueprint $table) {
            $table->unsignedSmallInteger('booked_seats')->default(0)->after('tables_id');
        });

        // Add booked_seats to reservation_hold_items (seats held during booking flow)
        Schema::table('reservation_hold_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('booked_seats')->default(0)->after('tables_id');
        });
    }

    public function down(): void
    {
        Schema::table('reservation_hold_items', function (Blueprint $table) {
            $table->dropColumn('booked_seats');
        });
        Schema::table('reservation_tables', function (Blueprint $table) {
            $table->dropColumn('booked_seats');
        });
        Schema::table('outlet_contents', function (Blueprint $table) {
            $table->dropColumn('allows_seat_booking');
        });
    }
};
