<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Shop;
use App\Support\Html;
use App\Support\Media;
use App\Support\TryOnOverlay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = Product::with(['primaryImage', 'category', 'brand', 'shop']);
        if ($shopId = $request->user()->shop_id) {
            $q->where('shop_id', $shopId);
        } else {
            if ($sh = $request->query('shop')) {
                $sh === 'own' ? $q->whereNull('shop_id') : $q->where('shop_id', $sh);
            }
            if ($ap = $request->query('approval')) {
                $q->where('approval_status', $ap);
            }
        }
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('sku', 'like', "%$s%"));
        }
        if ($c = $request->query('category')) {
            $q->where('category_id', $c);
        }
        if ($b = $request->query('brand')) {
            $q->where('brand_id', $b);
        }
        match ($request->query('stock')) {
            'low' => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_threshold'),
            'out' => $q->where('stock', 0),
            default => null,
        };
        if ($request->query('status') !== null && $request->query('status') !== '') {
            $q->where('is_active', $request->query('status') === 'active');
        }

        return view('admin.products.index', [
            'products' => $q->latest()->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'shops' => $request->user()->shop_id ? collect() : Shop::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', $this->formData(new Product(['is_active' => true, 'gender' => 'unisex', 'low_stock_threshold' => 5])));
    }

    public function store(ProductRequest $request)
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($this->payload($request));
            $this->syncRelations($product, $request);

            return $product;
        });
        TryOnOverlay::ensure($product);
        ActivityLog::record('product.create', $product, "Created product {$product->name}");

        return redirect()->route('admin.products.edit', $product)->with('success', $product->approval_status === 'pending' ? 'Product submitted. It will appear on the website once OpticValley approves it.' : 'Product created.');
    }

    public function edit(Product $product)
    {
        $this->guardOwnership($product);

        return view('admin.products.form', $this->formData($product->load(['images', 'variants', 'categories'])));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $this->guardOwnership($product);
        DB::transaction(function () use ($request, $product) {
            $product->update($this->payload($request, $product));
            $this->syncRelations($product, $request);
        });
        TryOnOverlay::ensure($product->refresh());
        ActivityLog::record('product.update', $product, "Updated product {$product->name}");

        return back()->with('success', 'Product saved.');
    }

    public function destroy(Product $product)
    {
        $this->guardOwnership($product);
        if ($product->hasMany(OrderItem::class)->exists()) {
            $product->update(['is_active' => false]);
            ActivityLog::record('product.archive', $product, "Archived product {$product->name} (has orders)");

            return back()->with('success', 'This product has orders, so it was hidden from the store instead of deleted.');
        }
        foreach ($product->images as $img) {
            Media::delete($img->path);
        }
        ActivityLog::record('product.delete', $product, "Deleted product {$product->name}");
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function destroyImage(ProductImage $image)
    {
        $this->guardOwnership($image->product);
        Media::delete($image->path);
        $image->delete();

        return back()->with('success', 'Image removed.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::with('parent')->orderBy('parent_id')->orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => ($c->parent ? $c->parent->name.' › ' : '').$c->name]),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'shops' => auth()->user()->shop_id ? collect() : Shop::orderBy('name')->pluck('name', 'id'),
        ];
    }

    /** Partner-shop staff can only touch their own shop's products. */
    private function guardOwnership(?Product $product): void
    {
        $shopId = auth()->user()->shop_id;
        abort_if($shopId && (! $product || $product->shop_id !== $shopId), 404);
    }

    private function payload(ProductRequest $request, ?Product $product = null): array
    {
        $data = $request->safe()->except(['images', 'variants', 'extra_categories', 'spec_keys', 'spec_values', 'image_order', 'image_alt', 'tryon_overlay_file', 'details']);
        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);
        $data['description'] = Html::clean($data['description'] ?? '');
        $specs = [];
        foreach ($request->input('spec_keys', []) as $i => $k) {
            if (trim((string) $k) !== '') {
                $specs[trim($k)] = (string) ($request->input('spec_values')[$i] ?? '');
            }
        }
        $data['specifications'] = $specs ?: null;
        $data['product_type'] = $data['product_type'] ?? $product?->product_type ?? 'eyewear';
        // keep only the proforma fields of the chosen product type, cleaned
        $details = [];
        foreach (Product::PROFORMA[$data['product_type']] as $key => $f) {
            $v = $request->input("details.$key");
            if ($f[1] === 'multi') {
                $v = array_values(array_intersect((array) $v, $f[2]));
            } elseif ($f[1] === 'select') {
                $v = in_array($v, $f[2], true) ? $v : null;
            } elseif ($f[1] === 'date') {
                $v = $v && strtotime((string) $v) ? date('Y-m-d', strtotime((string) $v)) : null;
            } else {
                $v = is_scalar($v) ? mb_substr(trim((string) $v), 0, 120) : null;
            }
            if ($v !== null && $v !== '' && $v !== []) {
                $details[$key] = $v;
            }
        }
        $data['details'] = $details ?: null;
        foreach (['tryon_scale' => 1, 'tryon_offset_x' => 0, 'tryon_offset_y' => 0] as $k => $def) {
            $data[$k] = (float) ($data[$k] ?? $def);
        }
        if ($request->hasFile('tryon_overlay_file')) {
            Media::delete($product?->tryon_overlay);
            $data['tryon_overlay'] = Media::store($request->file('tryon_overlay_file'), 'tryon');
        } elseif ($request->boolean('remove_tryon_overlay')) {
            Media::delete($product?->tryon_overlay);
            $data['tryon_overlay'] = null;
        }
        foreach (['prescription_enabled', 'tryon_enabled', 'is_featured', 'is_best_seller', 'is_new', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        $user = $request->user();
        if ($user->shop_id) {
            // Partner shops: products belong to their shop and go live only after OpticValley approves them.
            $shop = $user->shop;
            $data['shop_id'] = $shop->id;
            $data['approval_status'] = $product?->approval_status ?? ($shop->auto_approve ? 'approved' : 'pending');
            foreach (['is_featured', 'is_best_seller', 'is_new'] as $flag) {
                $data[$flag] = (bool) $product?->{$flag};
            }
        } else {
            $data['shop_id'] = $request->filled('shop_id') && Shop::whereKey($request->input('shop_id'))->exists() ? (int) $request->input('shop_id') : null;
            $data['approval_status'] = $data['shop_id'] && array_key_exists($request->input('approval_status'), Product::APPROVAL) ? $request->input('approval_status') : 'approved';
            $shop = $data['shop_id'] ? Shop::find($data['shop_id']) : null;
        }
        // Visible only when approved and the partner shop is active.
        $data['is_active'] = $data['is_active'] && $data['approval_status'] === 'approved' && (! $shop || $shop->is_active);

        return $data;
    }

    private function syncRelations(Product $product, ProductRequest $request): void
    {
        $product->categories()->sync(array_values(array_diff((array) $request->input('extra_categories', []), [$product->category_id])));

        foreach ($request->file('images', []) as $i => $file) {
            $product->images()->create(['path' => Media::store($file, 'products'), 'alt' => $product->name, 'sort_order' => 100 + $i]);
        }
        foreach ((array) $request->input('image_order', []) as $id => $order) {
            $product->images()->whereKey($id)->update(['sort_order' => (int) $order, 'alt' => $request->input("image_alt.$id") ?: $product->name]);
        }

        $keep = [];
        foreach ((array) $request->input('variants', []) as $v) {
            if (empty($v['name'])) {
                continue;
            }
            $attrs = ['name' => $v['name'], 'color_hex' => $v['color_hex'] ?? null, 'sku' => ($v['sku'] ?? null) ?: null, 'price_adjustment' => (float) ($v['price_adjustment'] ?? 0), 'stock' => (int) ($v['stock'] ?? 0)];
            $variant = ! empty($v['id']) ? $product->variants()->find($v['id']) : null;
            $variant ? $variant->update($attrs) : $variant = $product->variants()->create($attrs);
            $keep[] = $variant->id;
        }
        $product->variants()->whereNotIn('id', $keep)->delete();

        if ($keep) {
            // Product-level stock mirrors the sum of its variants.
            $product->update(['stock' => (int) $product->variants()->sum('stock')]);
        }
    }
}
