<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tables', 'deleted_at')) {
            Schema::table('tables', function (Blueprint $table): void {
                $table->softDeletes()->after('updated_at');
            });
        }

        // Lepaskan unique index lama (outlets_id, table_code) bila ada agar kode meja/kursi
        // yang sudah di-soft-delete dapat dibuat ulang; keunikan dijaga pada data aktif di controller.
        $indexes = collect(Schema::getIndexes('tables'))->pluck('name')->all();
        foreach (['tables_outlets_id_table_code_unique', 'uq_tables_outlet_code'] as $idx) {
            if (in_array($idx, $indexes, true)) {
                Schema::table('tables', function (Blueprint $table) use ($idx): void {
                    $table->dropUnique($idx);
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tables', 'deleted_at')) {
            Schema::table('tables', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
