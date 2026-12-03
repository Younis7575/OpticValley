@extends('layouts.store')
@section('title', 'Register your OpticShop')
@section('content')
<section class="container-x py-14 md:py-20">
    <div class="mx-auto max-w-3xl">
        <div class="text-center">
            <p class="eyebrow">Sell on OpticValley</p>
            <h1 class="mt-2 text-4xl md:text-5xl">Register your OpticShop</h1>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-muted">List your frames and sunglasses on OpticValley and reach customers across Pakistan. Send your details, our team reviews every request, and you will get an email once it is approved.</p>
            <p class="mt-3 text-sm text-muted">Already approved? <a href="{{ route('shops.login') }}" class="font-semibold text-ink underline underline-offset-4">Shop login</a></p>
        </div>

        @if (session('submitted'))
            <div class="card mt-10 p-8 text-center md:p-12">
                <span class="mx-auto grid size-14 place-items-center rounded-full bg-green-50 text-green-700"><x-icon name="check" class="size-7"/></span>
                <h2 class="mt-5 text-2xl">Request submitted</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted">Thank you! Your request for <strong class="text-ink">{{ session('submitted') }}</strong> has been sent to OpticValley. We have emailed you a confirmation, and we will email you again as soon as it is approved or declined.</p>
                <a href="{{ route('home') }}" class="btn-primary mt-7">Back to the store</a>
            </div>
        @else
            <form method="POST" action="{{ route('shops.register') }}" enctype="multipart/form-data" class="card mt-10 space-y-8 p-7 md:p-10">
                @csrf
                <div>
                    <h2 class="text-xl">Shop details</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="label" for="name">Shop name</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="e.g. Lahore Optics" class="field">@error('name')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror @error('slug')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="city">City</label><input id="city" name="city" value="{{ old('city') }}" required maxlength="80" placeholder="e.g. Rawalpindi" class="field">@error('city')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="logo">Shop logo (optional)</label><input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="field !py-2.5 text-sm">@error('logo')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
                        <div class="sm:col-span-2"><label class="label" for="address">Shop address</label><input id="address" name="address" value="{{ old('address') }}" required maxlength="255" placeholder="Shop #, market, area" class="field">@error('address')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
                        <div class="sm:col-span-2"><label class="label" for="notes">About your shop (optional)</label><textarea id="notes" name="notes" rows="3" maxlength="1000" placeholder="What do you sell, brands you carry, years in business…" class="field">{{ old('notes') }}</textarea></div>
                    </div>
                </div>
                <div>
                    <h2 class="text-xl">Owner &amp; login</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div><label class="label" for="owner_name">Owner name</label><input id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required maxlength="120" placeholder="e.g. Ali Khan" autocomplete="name" class="field">@error('owner_name')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="phone">Mobile number</label><input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required maxlength="40" placeholder="03XX XXXXXXX" autocomplete="tel" class="field">@error('phone')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
                        <div class="sm:col-span-2"><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" placeholder="you@example.com" autocomplete="email" class="field"><p class="mt-1 text-[11px] text-muted">You will sign in with this email, and we send order and approval emails here.</p>@error('email')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="password">Password</label><input id="password" type="password" name="password" required autocomplete="new-password" class="field"><p class="mt-1 text-[11px] text-muted">At least 8 characters with letters and numbers.</p>@error('password')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field"></div>
                    </div>
                </div>
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="terms" value="1" @checked(old('terms')) required class="mt-1 accent-ink"> <span>I confirm these details are correct and agree that OpticValley reviews my products before they go live.</span></label>
                @error('terms')<p class="-mt-6 text-xs text-sale">{{ $message }}</p>@enderror
                <button class="btn-primary w-full !py-4">Submit request</button>
            </form>
        @endif
    </div>
</section>
@endsection
