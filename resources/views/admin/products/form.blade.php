@extends('admin.layout')
@section('title', $product->exists ? 'Edit: '.$product->name : 'Add product')
@section('actions')
    @if ($product->exists)<a href="{{ route('product.show', $product) }}" target="_blank" class="a-btn-outline">View in store</a>@endif
@endsection
@section('content')
@php
    $specs = collect(old('spec_keys') ? array_combine(old('spec_keys'), old('spec_values')) : ($product->specifications ?? []))->map(fn ($v, $k) => ['k' => $k, 'v' => $v])->values();
    $variants = old('variants', $product->variants->map->only(['id', 'name', 'color_hex', 'sku', 'price_adjustment', 'stock'])->all());
@endphp
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="grid gap-6 xl:grid-cols-[1fr_340px]" x-data="{ ptype: @js(old('product_type', $product->product_type ?? 'eyewear')) }">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="space-y-6">
        <section class="a-card space-y-4 p-6" x-data="slugger(@js(old('slug', $product->slug)), {{ $product->exists ? 'true' : 'false' }})">
            <h2 class="font-bold">General</h2>
            <x-admin.field name="name" label="Product name" :value="$product->name" required x-on:input="fromName($event.target.value)"/>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="a-label" for="f_slug">URL slug</label><input id="f_slug" name="slug" x-model="slug" @input="locked = true" class="a-input"><p class="a-help">{{ url('/product') }}/<span x-text="slug"></span></p></div>
                <x-admin.field name="sku" label="SKU" :value="$product->sku" required/>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="a-label" for="f_ptype">Product type</label>
                    <select id="f_ptype" name="product_type" x-model="ptype" class="a-input">
                        @foreach (\App\Models\Product::TYPES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                    </select>
                    <p class="a-help">Decides which product details (proforma) are asked below.</p>
                </div>
                <x-admin.field name="model_number" label="Model / model number" :value="$product->model_number" placeholder="e.g. RB3025, Air Optix Colors"/>
            </div>
            <x-admin.field name="short_description" type="textarea" rows="2" label="Short description" :value="$product->short_description" help="Shown near the price and in search results (max 500 characters)."/>
            <x-admin.richtext name="description" label="Full description" :value="$product->description"/>
        </section>

        <section class="a-card p-6">
            <h2 class="font-bold">Images</h2>
            @if ($product->images->isNotEmpty())
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($product->images as $img)
                        <div class="rounded-xl border border-line p-2">
                            <img src="{{ $img->url }}" alt="" class="aspect-square w-full rounded-lg bg-paper object-cover">
                            <div class="mt-2 flex items-center gap-2">
                                <input type="number" name="image_order[{{ $img->id }}]" value="{{ $img->sort_order }}" class="a-input !w-16 !px-2 !py-1 text-xs" title="Order (lowest first = main image)">
                                <button type="submit" form="del-img-{{ $img->id }}" class="ml-auto text-xs font-semibold text-sale" onclick="return confirm('Remove this image?')">Remove</button>
                            </div>
                            <input name="image_alt[{{ $img->id }}]" value="{{ $img->alt }}" placeholder="Alt text" class="a-input mt-2 !px-2 !py-1 text-xs">
                        </div>
                    @endforeach
                </div>
            @endif
            <label class="mt-4 flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2 border-dashed border-line px-4 py-8 text-center text-sm text-muted hover:border-brand" x-data="{ n: 0 }">
                <span class="font-semibold text-ink">Upload images</span>
                <span x-text="n ? n + ' file(s) selected' : 'JPG, PNG or WebP · up to 12 · 4 MB each. The lowest order number is the main image.'"></span>
                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="n = $event.target.files.length">
            </label>
        </section>

        <section class="a-card space-y-4 p-6">
            <h2 class="font-bold">Pricing & inventory</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-admin.field name="price" type="number" step="0.01" min="0" label="Regular price" :value="$product->price" required/>
                <x-admin.field name="sale_price" type="number" step="0.01" min="0" label="Sale price" :value="$product->sale_price" help="Leave empty for no discount."/>
                <x-admin.field name="stock" type="number" min="0" label="Stock" :value="$product->stock ?? 0" required help="Auto-calculated when variants exist."/>
                <x-admin.field name="low_stock_threshold" type="number" min="0" label="Low-stock alert at" :value="$product->low_stock_threshold" required/>
            </div>
        </section>

        <section class="a-card p-6" x-data="repeater({{ Js::from(collect($variants)->map(fn ($v) => $v + ['_k' => uniqid()])->values()) }})">
            <div class="flex items-center justify-between"><div><h2 class="font-bold">Colour variants</h2><p class="text-xs text-muted">Each colour can have its own stock, SKU and price adjustment.</p></div><button type="button" @click="add({ color_hex: '#1a1a1a', stock: 0, price_adjustment: 0 })" class="a-btn-outline !py-2 text-xs">+ Add colour</button></div>
            <div class="mt-4 space-y-2">
                <template x-for="(row, i) in rows" :key="row._k">
                    <div class="grid grid-cols-[44px_1fr_1fr_100px_90px_auto] items-center gap-2">
                        <input type="hidden" :name="`variants[${i}][id]`" :value="row.id">
                        <input type="color" :name="`variants[${i}][color_hex]`" x-model="row.color_hex" class="h-10 w-11 cursor-pointer rounded-lg border border-line">
                        <input :name="`variants[${i}][name]`" x-model="row.name" placeholder="Colour name" class="a-input">
                        <input :name="`variants[${i}][sku]`" x-model="row.sku" placeholder="SKU (optional)" class="a-input">
                        <input type="number" step="0.01" :name="`variants[${i}][price_adjustment]`" x-model="row.price_adjustment" placeholder="+/- price" class="a-input" title="Price adjustment">
                        <input type="number" min="0" :name="`variants[${i}][stock]`" x-model="row.stock" placeholder="Stock" class="a-input" title="Stock">
                        <button type="button" @click="remove(i)" class="px-2 text-lg text-muted hover:text-sale" aria-label="Remove">×</button>
                    </div>
                </template>
                <p x-show="!rows.length" class="rounded-xl bg-paper px-4 py-6 text-center text-xs text-muted">No variants — the product uses its main stock.</p>
            </div>
        </section>

        <section class="a-card space-y-5 p-6">
            <div><h2 class="font-bold">Product details</h2><p class="text-xs text-muted" x-text="{ eyewear: 'Frame, size and lens details for eyeglasses and sunglasses.', contact_lens: 'Power, curve and pack details for contact lenses.', accessory: 'Type, material and pack details for accessories.' }[ptype]"></p></div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-admin.field name="gender" type="select" label="Gender" :value="$product->gender" :options="\App\Models\Product::GENDERS"/>
            </div>

            <div x-show="ptype === 'eyewear'" class="space-y-4">
                <p class="a-label !mb-0">Frame</p>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <x-admin.field name="frame_type" type="select" label="Frame type" :value="$product->frame_type" :options="collect(['' => '— Select —'])->union(\App\Models\Product::FRAME_TYPES)"/>
                    <div><label class="a-label">Frame shape</label><input name="frame_shape" list="shapes" value="{{ old('frame_shape', $product->frame_shape) }}" class="a-input"><datalist id="shapes">@foreach (\App\Models\Product::SHAPES as $s)<option value="{{ $s }}">@endforeach</datalist></div>
                    <div><label class="a-label">Frame material</label><input name="frame_material" list="materials" value="{{ old('frame_material', $product->frame_material) }}" class="a-input"><datalist id="materials">@foreach (\App\Models\Product::MATERIALS as $s)<option value="{{ $s }}">@endforeach</datalist></div>
                    <div><label class="a-label">Frame colour</label><input name="frame_color" list="colors" value="{{ old('frame_color', $product->frame_color) }}" class="a-input"><datalist id="colors">@foreach (array_keys(\App\Support\FrameArt::COLORS) as $s)<option value="{{ $s }}">@endforeach</datalist></div>
                    <x-admin.field name="frame_size" label="Frame size" :value="$product->frame_size" placeholder="e.g. Medium"/>
                    <x-admin.field name="lens_info" label="Lens note (optional)" :value="$product->lens_info" placeholder="e.g. UV400 polarised"/>
                </div>
            </div>

            @foreach (\App\Models\Product::PROFORMA as $type => $fields)
                <div x-show="ptype === '{{ $type }}'" class="space-y-4">
                    <p class="a-label !mb-0">{{ ['eyewear' => 'Dimensions & lenses', 'contact_lens' => 'Contact lens details', 'accessory' => 'Accessory details'][$type] }}</p>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($fields as $key => [$label, $kind, $opt])
                            @php $val = old("details.$key", ($product->product_type ?? 'eyewear') === $type ? ($product->details[$key] ?? null) : null); $unit = $fields[$key][3] ?? null; @endphp
                            @if ($kind === 'multi')
                                <div class="sm:col-span-2 lg:col-span-3">
                                    <p class="a-label">{{ $label }}</p>
                                    <div class="flex flex-wrap gap-x-5 gap-y-2">
                                        @foreach ($opt as $o)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="details[{{ $key }}][]" value="{{ $o }}" @checked(in_array($o, (array) $val, true)) :disabled="ptype !== '{{ $type }}'"> {{ $o }}</label>@endforeach
                                    </div>
                                </div>
                            @else
                                <div>
                                    <label class="a-label" for="d_{{ $type }}_{{ $key }}">{{ $label }}@if ($unit) <span class="font-normal normal-case text-muted">({{ $unit }})</span>@endif</label>
                                    @if ($kind === 'select')
                                        <select id="d_{{ $type }}_{{ $key }}" name="details[{{ $key }}]" class="a-input" :disabled="ptype !== '{{ $type }}'"><option value="">— Select —</option>@foreach ($opt as $o)<option @selected($val === $o)>{{ $o }}</option>@endforeach</select>
                                    @else
                                        <input id="d_{{ $type }}_{{ $key }}" name="details[{{ $key }}]" type="{{ $kind === 'number' ? 'number' : ($kind === 'date' ? 'date' : 'text') }}" @if ($kind === 'number') step="any" min="0" @endif value="{{ $val }}" placeholder="{{ is_string($opt) ? $opt : '' }}" class="a-input" :disabled="ptype !== '{{ $type }}'">
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div x-data="repeater({{ Js::from($specs->map(fn ($s) => $s + ['_k' => uniqid()])) }})">
                <div class="flex items-center justify-between"><p class="a-label !mb-0">Extra specifications</p><button type="button" @click="add({ k: '', v: '' })" class="text-xs font-semibold text-brand">+ Add row</button></div>
                <div class="mt-2 space-y-2">
                    <template x-for="(row, i) in rows" :key="row._k">
                        <div class="flex gap-2"><input name="spec_keys[]" x-model="row.k" placeholder="e.g. Bridge" class="a-input"><input name="spec_values[]" x-model="row.v" placeholder="e.g. 18 mm" class="a-input"><button type="button" @click="remove(i)" class="px-2 text-lg text-muted hover:text-sale">×</button></div>
                    </template>
                </div>
            </div>
        </section>

        <section x-show="ptype === 'eyewear'" class="a-card space-y-4 p-6" x-data="{ prev: @js($product->tryon_overlay ? \App\Support\Media::url($product->tryon_overlay) : null) }">
            <div><h2 class="font-bold">Virtual Try-On</h2><p class="text-xs text-muted">Upload a front-view PNG/WebP of this exact frame with a transparent background and see-through lenses. If you skip it, one is made automatically from the main product photo when you save.</p></div>
            <x-admin.toggle name="tryon_enabled" label="Enable Virtual Try-On for this frame" :checked="$product->tryon_enabled"/>
            <div class="grid gap-4 sm:grid-cols-[200px_1fr]">
                <label class="grid aspect-[4/3] cursor-pointer place-items-center overflow-hidden rounded-xl border-2 border-dashed border-line bg-[repeating-conic-gradient(#f3f0ea_0_25%,#fff_0_50%)] bg-[length:16px_16px] text-xs text-muted hover:border-brand">
                    <img x-show="prev" :src="prev" class="size-full object-contain" alt="">
                    <span x-show="!prev">Upload overlay</span>
                    <input type="file" name="tryon_overlay_file" accept="image/png,image/webp" class="sr-only" @change="const f=$event.target.files[0]; if (f) prev = URL.createObjectURL(f)">
                </label>
                <div class="grid gap-3 sm:grid-cols-3">
                    <x-admin.field name="tryon_scale" type="number" step="0.01" min="0.5" max="2" label="Width scale" :value="$product->tryon_scale ?? 1" help="1 = face width"/>
                    <x-admin.field name="tryon_offset_x" type="number" step="0.01" min="-0.5" max="0.5" label="Horizontal offset" :value="$product->tryon_offset_x ?? 0"/>
                    <x-admin.field name="tryon_offset_y" type="number" step="0.01" min="-0.5" max="0.5" label="Vertical offset" :value="$product->tryon_offset_y ?? 0" help="+ moves down"/>
                    @if ($product->tryon_overlay)<label class="flex items-center gap-2 text-xs text-muted sm:col-span-3"><input type="checkbox" name="remove_tryon_overlay" value="1"> Remove current overlay</label>@endif
                </div>
            </div>
        </section>

        <section class="a-card space-y-4 p-6">
            <h2 class="font-bold">Search engine listing</h2>
            <x-admin.field name="meta_title" label="Meta title" :value="$product->meta_title" help="Defaults to the product name."/>
            <x-admin.field name="meta_description" type="textarea" rows="2" label="Meta description" :value="$product->meta_description" help="Defaults to the short description."/>
        </section>
    </div>

    <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
        <section class="a-card space-y-4 p-5">
            <x-admin.toggle name="is_active" label="Visible in store" :checked="$product->is_active"/>
            <x-admin.toggle name="prescription_enabled" label="Prescription lenses available" :checked="$product->prescription_enabled" help="Shows the lens & prescription selector."/>
            @if (auth()->user()->shop_id)
                @php $ap = $product->approval_status ?? 'pending'; @endphp
                <div class="rounded-xl px-3 py-2 text-xs font-semibold {{ $ap === 'approved' ? 'bg-green-50 text-green-800' : ($ap === 'rejected' ? 'bg-sale/10 text-sale' : 'bg-gold/15 text-[#8a6a35]') }}">
                    {{ $product->exists ? \App\Models\Product::APPROVAL[$ap] : 'New products go live after OpticValley approves them.' }}
                </div>
            @else
                <x-admin.toggle name="is_featured" label="Featured" :checked="$product->is_featured"/>
                <x-admin.toggle name="is_best_seller" label="Best seller" :checked="$product->is_best_seller"/>
                <x-admin.toggle name="is_new" label="New arrival" :checked="$product->is_new"/>
                @if ($shops->isNotEmpty())
                    <x-admin.field name="shop_id" type="select" label="Partner shop (OpticShop)" :value="$product->shop_id" :options="collect(['' => '— OpticValley (own stock) —'])->union($shops)"/>
                    <x-admin.field name="approval_status" type="select" label="Approval (partner products)" :value="$product->approval_status ?? 'approved'" :options="\App\Models\Product::APPROVAL" help="Partner products show on the website only when Approved and Visible."/>
                @endif
            @endif
            <button class="a-btn-primary w-full">{{ $product->exists ? 'Save changes' : 'Create product' }}</button>
        </section>
        <section class="a-card space-y-4 p-5">
            <x-admin.field name="category_id" type="select" label="Primary category" :value="$product->category_id" :options="collect(['' => '— None —'])->union($categories)"/>
            <div>
                <span class="a-label">Also show in</span>
                <div class="max-h-56 space-y-1 overflow-y-auto rounded-xl border border-line p-3">
                    @php $extra = old('extra_categories', $product->exists ? $product->categories->pluck('id')->all() : []); @endphp
                    @foreach ($categories as $id => $name)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="extra_categories[]" value="{{ $id }}" @checked(in_array($id, $extra))> {{ $name }}</label>
                    @endforeach
                </div>
            </div>
            <x-admin.field name="brand_id" type="select" label="Brand" :value="$product->brand_id" :options="collect(['' => '— None —'])->union($brands)"/>
        </section>
        @if ($product->exists)
            <section class="a-card p-5 text-xs text-muted">
                <p>Sold: <strong class="text-ink">{{ $product->sold_count }}</strong> · Rating: <strong class="text-ink">{{ number_format($product->rating_avg, 1) }}</strong> ({{ $product->rating_count }})</p>
                <p class="mt-1">Updated {{ $product->updated_at->diffForHumans() }}</p>
            </section>
        @endif
    </aside>
</form>
@if ($product->exists)
    @foreach ($product->images as $img)<form id="del-img-{{ $img->id }}" method="POST" action="{{ route('admin.products.images.destroy', $img) }}">@csrf @method('DELETE')</form>@endforeach
    <div class="mt-6 flex justify-end"><x-admin.delete :action="route('admin.products.destroy', $product)" label="Delete this product" class="a-btn-danger"/></div>
@endif
@endsection
