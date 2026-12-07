@extends('admin.auth._shell')
@section('title', 'Forgot password')
@section('content')
<form method="POST" action="{{ route('admin.password.request') }}" class="space-y-5">
    @csrf
    <div><h1 class="font-display text-3xl">Forgot password</h1><p class="mt-1 text-sm text-muted">Enter your account email. We will send you a 6-digit code to reset your password.</p></div>
    <div><label class="a-label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@example.com" class="a-input !py-3">@error('email')<p class="mt-1 text-xs text-sale">{{ $message }}</p>@enderror</div>
    <button class="a-btn-primary w-full !py-3">Send code</button>
    <p class="text-center text-sm"><a href="{{ route('admin.login') }}" class="font-semibold underline underline-offset-4">Back to sign in</a></p>
</form>
@endsection
