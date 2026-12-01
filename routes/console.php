<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tryon:overlays', function () {
    $n = 0;
    \App\Models\Product::where('tryon_enabled', true)->whereNull('tryon_overlay')->each(function ($p) use (&$n) {
        \App\Support\TryOnOverlay::ensure($p);
        if ($p->refresh()->tryon_overlay) { $n++; $this->line("#{$p->id} {$p->name}"); }
    });
    $this->info("Generated $n overlays.");
})->purpose('Build missing Virtual Try-On overlays from product photos');
