<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outlets', function (Blueprint $table): void {
            $table->string('image_path')->nullable();
        });

        if (Schema::hasTable('app_settings')) {
            $setting = DB::table('app_settings')->where('key', 'hero_slides_json')->first();
            $slides = is_string($setting?->value) ? json_decode($setting->value, true) : [];
            $videos = is_array($slides) ? array_values(array_filter($slides, fn ($slide) => is_array($slide) && ($slide['media_type'] ?? '') === 'video')) : [];
            if ($videos === []) {
                DB::table('app_settings')->where('key', 'hero_slides_json')->delete();
            } else {
                DB::table('app_settings')->where('key', 'hero_slides_json')->update(['value' => json_encode($videos)]);
            }
        }

        if (Schema::hasTable('outlet_contents')) {
            DB::table('outlet_contents')->whereNotNull('image_path')->update(['image_path' => null]);
        }

        if (! app()->environment('testing')) {
            $public = Storage::disk('public');
            foreach ($public->allFiles('hero-slides') as $path) {
                if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)) $public->delete($path);
            }
            Storage::disk('public')->deleteDirectory('outlet-content');

            foreach (['FE1.jpg', 'FE2.jpg', 'FE3.jpg', 'FE4.jpg', 'IK1.jpg', 'IK2.jpg', 'IK3.jpg'] as $filename) {
                $path = public_path('images/hero/' . $filename);
                if (File::exists($path)) File::delete($path);
            }
        }
    }

    public function down(): void
    {
        Schema::table('outlets', function (Blueprint $table): void {
            $table->dropColumn('image_path');
        });
    }
};
