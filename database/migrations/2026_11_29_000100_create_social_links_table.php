<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_links', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->string('url', 255);
            $t->string('logo')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Carry over the links that were saved in Settings → SEO & social.
        $i = 0;
        foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'] as $key => $name) {
            $url = DB::table('settings')->where('key', 'social_'.$key)->value('value');
            if ($url && ! in_array(rtrim($url, '/'), ['https://instagram.com', 'https://facebook.com'], true)) {
                DB::table('social_links')->insert(['name' => $name, 'url' => $url, 'sort_order' => $i++, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('social_links');
    }
};
