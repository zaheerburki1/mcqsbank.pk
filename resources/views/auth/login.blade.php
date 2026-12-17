@extends('layouts.app')
@section('title', 'Sign in — PAKMCQSBANK')
@section('content')
<section class="container-page grid min-h-[70vh] place-items-center py-12">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center"><span class="badge">Welcome back</span><h1 class="mt-4 text-3xl font-black tracking-tight text-ink-900">Sign in to your account</h1><p class="mt-2 text-slate-500">Continue your competitive exam preparation.</p></div>
        <form class="card grid gap-5" method="post" action="{{ route('login') }}">
            @csrf
            <div><label class="form-label" for="email">Email address</label><input class="form-input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><div class="mb-1.5 flex justify-between gap-3"><label class="form-label mb-0" for="password">Password</label><a class="text-sm font-semibold text-brand-700 hover:text-brand-800" href="{{ route('password.request') }}">Forgot password?</a></div><input class="form-input" id="password" name="password" type="password" required autocomplete="current-password">@error('password')<p class="form-error">{{ $message }}</p>@enderror</div>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" type="checkbox" name="remember" value="1">Remember me</label>
            <button class="button-primary w-full" type="submit">Sign in</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">New to PAKMCQSBANK? <a class="font-semibold text-brand-700" href="{{ route('register') }}">Create an account</a></p>
    </div>
</section>
@endsection
