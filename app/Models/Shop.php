<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A partner optical shop (OpticShop) that lists its own products on OpticValley. */
class Shop extends Model
{
    protected $fillable = ['name', 'slug', 'owner_name', 'phone', 'email', 'city', 'address', 'logo', 'auto_approve', 'show_in_menu', 'is_active', 'notes'];

    protected $casts = ['auto_approve' => 'boolean', 'show_in_menu' => 'boolean', 'is_active' => 'boolean'];

    public const ITEM_STATUSES = ['new' => 'New', 'processing' => 'Processing', 'ready' => 'Ready for pickup', 'shipped' => 'Handed over / shipped', 'cancelled' => 'Cancelled'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Media::url($this->logo) : null;
    }
}
