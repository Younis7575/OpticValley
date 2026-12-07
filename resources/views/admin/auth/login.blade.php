@extends('admin.auth._shell')
@section('content')
<form method="POST" action="{{ route('admin.login') }}" class="space-y-5">
    @csrf
    <div><h1 class="font-display text-3xl">Sign in</h1><p class="mt-1 text-sm text-muted">OpticValley staff and OpticShop partners.</p></div>
    <div><label class="a-label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="a-input !py-3">@error('email')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
    <div>
        <div class="flex items-center justify-between"><label class="a-label" for="password">Password</label><a href="{{ route('admin.password.request') }}" class="mb-1.5 text-xs font-semibold text-ink underline underline-offset-4">Forgot password?</a></div>
        <input id="password" type="password" name="password" required class="a-input !py-3">
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Remember me</label>
    <button class="a-btn-primary w-full !py-3">Sign in</button>
</form>
<p class="mt-6 text-center text-sm text-muted">Own an optical shop? <a href="{{ route('shops.register') }}" class="font-semibold text-ink underline underline-offset-4">Register your OpticShop</a></p>
@endsection
