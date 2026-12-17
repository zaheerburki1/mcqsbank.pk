@extends('layouts.app')
@section('title', 'Create account — PAKMCQSBANK')
@section('content')
<section class="container-page grid min-h-[70vh] place-items-center py-12">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center"><span class="badge">Start preparing</span><h1 class="mt-4 text-3xl font-black tracking-tight text-ink-900">Create your student account</h1><p class="mt-2 text-slate-500">Save MCQs and track your practice test progress.</p></div>
        <form class="card grid gap-5" method="post" action="{{ route('register') }}">
            @csrf
            <div><label class="form-label" for="name">Full name</label><input class="form-input" id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="email">Email address</label><input class="form-input" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password">Password</label><input class="form-input" id="password" name="password" type="password" required autocomplete="new-password"><p class="mt-1 text-xs text-slate-500">Use at least 10 characters with uppercase, lowercase, number, and symbol.</p>@error('password')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
            <button class="button-primary w-full" type="submit">Create account</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">Already have an account? <a class="font-semibold text-brand-700" href="{{ route('login') }}">Sign in</a></p>
    </div>
</section>
@endsection
