<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

class RailwayDemoSnapshotSeeder extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('outlets') && DB::table('outlets')->count() > 0) {
            $this->command?->info('Database sudah berisi data outlet, melewati seeding snapshot awal.');
            return;
        }

        $snapshotPath = database_path('seeders/snapshots/demo_snapshot.json');

        if (! is_file($snapshotPath)) {
            $this->command?->warn('File demo_snapshot.json tidak ditemukan, menjalankan seeder standar.');
            $this->call([
                DummyUsersSeeder::class,
                OutletTableSeeder::class,
                MenuDemoSeeder::class,
                TaxServiceDemoSeeder::class,
                DemoDashboardSeeder::class,
            ]);
            return;
        }

        $payload = json_decode((string) file_get_contents($snapshotPath), true);
        if (! is_array($payload)) {
            throw new \RuntimeException('Gagal membaca demo_snapshot.json.');
        }

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($payload as $table => $rows) {
                if (! is_array($rows) || $rows === [] || ! Schema::hasTable($table)) {
                    continue;
                }

                DB::table($table)->truncate();

                foreach (array_chunk($rows, 100) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        $this->command?->info('Snapshot data demo Novotel & Ibis berhasil dimuat.');
    }
}
