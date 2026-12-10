<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tables', 'visibility')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->string('visibility', 20)->default('public')->after('outlet_contents_id');
            });
        }
        if (! Schema::hasColumn('tables', 'booking_unit')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->string('booking_unit', 20)->default('table')->after('visibility');
            });
        }

        DB::table('tables')
            ->whereNotNull('outlet_contents_id')
            ->update(['visibility' => 'event_only']);
    }

    public function down(): void
    {
        Schema::table('tables', function (Blueprint $table) {
            $cols = array_filter(['visibility', 'booking_unit'], fn ($c) => Schema::hasColumn('tables', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
