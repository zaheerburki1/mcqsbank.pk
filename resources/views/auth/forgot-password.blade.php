@extends('layouts.app')
@section('title', 'Reset password — PAKMCQSBANK')
@section('content')
<section class="container-page grid min-h-[65vh] place-items-center py-12">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center"><h1 class="text-3xl font-black tracking-tight text-ink-900">Reset your password</h1><p class="mt-2 text-slate-500">We’ll email you a secure reset link.</p></div>
        @if(session('status'))<div class="mb-4 rounded-xl bg-brand-50 p-4 text-sm font-semibold text-brand-700">{{ session('status') }}</div>@endif
        <form class="card grid gap-5" method="post" action="{{ route('password.email') }}">
            @csrf
            <div><label class="form-label" for="email">Email address</label><input class="form-input" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <button class="button-primary w-full" type="submit">Send reset link</button>
        </form>
    </div>
</section>
@endsection
