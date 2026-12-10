<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('outlet_contents', 'uses_custom_layout')) {
            Schema::table('outlet_contents', function (Blueprint $table) {
                $table->boolean('uses_custom_layout')->default(false)->after('allows_seat_booking');
            });
        }
        if (! Schema::hasColumn('outlet_contents', 'custom_floor_plan_path')) {
            Schema::table('outlet_contents', function (Blueprint $table) {
                $table->string('custom_floor_plan_path', 255)->nullable()->after('uses_custom_layout');
            });
        }

        if (! Schema::hasColumn('tables', 'outlet_contents_id')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->foreignId('outlet_contents_id')
                    ->nullable()
                    ->after('areas_id')
                    ->constrained('outlet_contents', 'outlet_contents_id')
                    ->cascadeOnDelete();
            });
        }

        Schema::table('tables', function (Blueprint $table) {
            $table->unsignedBigInteger('areas_id')->nullable()->change();
        });

        // Create the replacement composite index FIRST so MySQL keeps an index for outlets_id FK
        if (! Schema::hasIndex('tables', 'uq_outlet_event_table_code')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->unique(['outlets_id', 'outlet_contents_id', 'table_code'], 'uq_outlet_event_table_code');
            });
        }

        if (Schema::hasIndex('tables', 'tables_outlets_id_table_code_unique')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->dropUnique('tables_outlets_id_table_code_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasIndex('tables', 'tables_outlets_id_table_code_unique')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->unique(['outlets_id', 'table_code']);
            });
        }

        if (Schema::hasIndex('tables', 'uq_outlet_event_table_code')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->dropUnique('uq_outlet_event_table_code');
            });
        }

        if (Schema::hasColumn('tables', 'outlet_contents_id')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->dropConstrainedForeignId('outlet_contents_id');
            });
        }

        Schema::table('tables', function (Blueprint $table) {
            $table->unsignedBigInteger('areas_id')->nullable(false)->change();
        });

        Schema::table('outlet_contents', function (Blueprint $table) {
            $cols = array_filter(['uses_custom_layout', 'custom_floor_plan_path'], fn ($c) => Schema::hasColumn('outlet_contents', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
