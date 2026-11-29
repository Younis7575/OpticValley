<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SocialLink extends Model
{
    protected $fillable = ['name', 'url', 'logo', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /** Built-in icons used when no logo is uploaded. */
    public const ICONS = ['instagram', 'facebook', 'tiktok', 'youtube'];

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Media::url($this->logo) : null;
    }

    public function getIconAttribute(): ?string
    {
        $key = Str::lower(preg_replace('/\W/', '', $this->name));

        return in_array($key, self::ICONS, true) ? $key : null;
    }
}
