<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'brand_id', 'shop_id', 'approval_status', 'name', 'slug', 'sku', 'product_type', 'model_number', 'details', 'short_description', 'description',
        'price', 'sale_price', 'stock', 'low_stock_threshold', 'gender', 'frame_shape', 'frame_type', 'frame_material',
        'frame_color', 'frame_size', 'lens_info', 'specifications', 'prescription_enabled', 'tryon_enabled', 'tryon_overlay', 'tryon_scale', 'tryon_offset_x', 'tryon_offset_y', 'is_featured',
        'is_best_seller', 'is_new', 'is_active', 'meta_title', 'meta_description',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'specifications' => 'array',
        'details' => 'array',
        'prescription_enabled' => 'boolean',
        'tryon_enabled' => 'boolean',
        'tryon_scale' => 'float',
        'tryon_offset_x' => 'float',
        'tryon_offset_y' => 'float',
        'is_featured' => 'boolean',
        'is_best_seller' => 'boolean',
        'is_new' => 'boolean',
        'is_active' => 'boolean',
        'rating_avg' => 'float',
    ];

    public const TYPES = ['eyewear' => 'Eyeglasses / Sunglasses', 'contact_lens' => 'Contact lenses', 'accessory' => 'Accessories'];

    /**
     * Product proforma: the extra fields each product type collects (stored in `details`).
     * [label, input kind, options|placeholder, unit]
     */
    public const PROFORMA = [
        'eyewear' => [
            'eye_size' => ['Eye size (lens width)', 'number', 'e.g. 52', 'mm'],
            'bridge' => ['Bridge', 'number', 'e.g. 18', 'mm'],
            'temple' => ['Temple (arm) length', 'number', 'e.g. 140', 'mm'],
            'lens_type' => ['Lens type', 'select', ['Demo / plain', 'Single vision', 'Blue-light (blue cut)', 'Photochromic', 'Polarised', 'Tinted / sun', 'Progressive', 'Bifocal']],
            'lens_features' => ['Lens features', 'multi', ['UV400 protection', 'Anti-glare (AR coating)', 'Blue-light filter', 'Scratch resistant', 'Polarised', 'Photochromic', 'Water repellent', 'Impact resistant']],
        ],
        'contact_lens' => [
            'product_line' => ['Product line', 'text', 'e.g. Air Optix Colors'],
            'lens_category' => ['Lens category', 'select', ['Colour', 'Spherical', 'Toric']],
            'replacement' => ['Replacement', 'select', ['Daily', 'Bi-weekly', 'Monthly', '3-monthly', '6-monthly', 'Yearly']],
            'lens_colour' => ['Colour', 'text', 'e.g. Grey, Hazel (leave empty if clear)'],
            'sph' => ['Power (SPH) range', 'text', 'e.g. 0.00 to -8.00'],
            'cyl' => ['CYL', 'text', 'e.g. -0.75, -1.25, -1.75'],
            'axis' => ['Axis', 'text', 'e.g. 10° to 180° in 10° steps'],
            'base_curve' => ['Base curve (BC)', 'text', 'e.g. 8.6', 'mm'],
            'diameter' => ['Diameter (DIA)', 'text', 'e.g. 14.2', 'mm'],
            'material' => ['Material', 'text', 'e.g. Silicone hydrogel'],
            'water_content' => ['Water content', 'number', 'e.g. 38', '%'],
            'pack_size' => ['Pack size', 'text', 'e.g. 2 lenses per box'],
            'expiry' => ['Expiry date', 'date', ''],
        ],
        'accessory' => [
            'accessory_type' => ['Product type', 'select', ['Glasses case', 'Cleaning cloth', 'Lens solution', 'Cleaning spray', 'Chain / cord', 'Nose pads', 'Repair kit', 'Contact lens case', 'Other']],
            'material' => ['Material', 'text', 'e.g. Microfibre, leather'],
            'colour' => ['Colour', 'text', 'e.g. Black'],
            'pack_quantity' => ['Pack quantity', 'text', 'e.g. 1 piece, 360 ml'],
        ],
    ];

    /** Proforma details as label => readable value, for the product page. */
    public function detailRows(): array
    {
        $rows = [];
        foreach (self::PROFORMA[$this->product_type ?? 'eyewear'] ?? [] as $key => $f) {
            $v = $this->details[$key] ?? null;
            if ($v === null || $v === '' || $v === []) {
                continue;
            }
            if (is_array($v)) {
                $v = implode(', ', $v);
            } elseif ($f[1] === 'date') {
                $v = \Illuminate\Support\Carbon::parse($v)->format('M Y');
            }
            $rows[$f[0]] = $v.(isset($f[3]) && $f[3] ? ($f[3] === '%' ? '%' : ' '.$f[3]) : '');
        }

        return $rows;
    }

    public const GENDERS = ['men' => 'Men', 'women' => 'Women', 'kids' => 'Kids', 'unisex' => 'Unisex'];

    public const FRAME_TYPES = ['full-rim' => 'Full Frame', 'half-rim' => 'Half Frame', 'rimless' => 'Rimless Frame'];

    public const SHAPES = ['round', 'rectangle', 'square', 'aviator', 'cat-eye', 'oval', 'wayfarer', 'geometric'];

    public const MATERIALS = ['acetate', 'metal', 'titanium', 'tr90', 'stainless steel', 'mixed'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public const APPROVAL = ['pending' => 'Pending approval', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_category');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('is_approved', true)->latest();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeInCategory(Builder $q, Category $category): Builder
    {
        $ids = $category->descendantIds();

        return $q->where(fn ($w) => $w->whereIn('category_id', $ids)
            ->orWhereHas('categories', fn ($c) => $c->whereIn('categories.id', $ids)));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getFinalPriceAttribute(): float
    {
        return (float) ($this->hasDiscount() ? $this->sale_price : $this->price);
    }

    public function hasDiscount(): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price > 0 && (float) $this->sale_price < (float) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        return $this->hasDiscount() ? (int) round((1 - $this->sale_price / $this->price) * 100) : 0;
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock > 0 && $this->stock <= $this->low_stock_threshold;
    }

    public function getImageUrlAttribute(): ?string
    {
        $img = $this->relationLoaded('images') ? $this->images->first() : $this->primaryImage;

        return $img?->url;
    }

    public function hasTryOn(): bool
    {
        return $this->tryon_enabled && $this->tryon_overlay;
    }

    public function tryOnPayload(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'url' => route('product.show', $this), 'price' => money($this->final_price),
            'thumb' => $this->image_url, 'overlay' => Media::url($this->tryon_overlay),
            'scale' => (float) $this->tryon_scale, 'dx' => (float) $this->tryon_offset_x, 'dy' => (float) $this->tryon_offset_y,
        ];
    }

    public function recalculateRating(): void
    {
        $stats = $this->reviews()->where('is_approved', true)->selectRaw('AVG(rating) as avg, COUNT(*) as cnt')->first();
        $this->forceFill(['rating_avg' => round((float) $stats->avg, 2), 'rating_count' => (int) $stats->cnt])->saveQuietly();
    }
}
