@extends('layouts.store')
@section('title', 'Please wait a moment')
@section('noindex', true)
@section('content')
<section class="container-x grid min-h-[60vh] place-items-center py-20 text-center">
    <div>
        <p class="font-display text-[8rem] leading-none text-ink/10">429</p>
        <h1 class="-mt-6 text-4xl">Too many tries in a short time.</h1>
        <p class="mt-3 text-muted">Please wait about a minute, then go back and try again. Your details are safe.</p>
        <div class="mt-8 flex justify-center gap-3"><a href="{{ url()->previous() }}" class="btn-primary">Go back</a><a href="{{ route('home') }}" class="btn-outline">Go home</a></div>
    </div>
</section>
@endsection
