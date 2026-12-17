@extends('layouts.app')
@section('title', 'Choose a new password — PAKMCQSBANK')
@section('content')
<section class="container-page grid min-h-[65vh] place-items-center py-12">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center"><h1 class="text-3xl font-black tracking-tight text-ink-900">Choose a new password</h1><p class="mt-2 text-slate-500">Use a strong password you haven’t used before.</p></div>
        <form class="card grid gap-5" method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div><label class="form-label" for="email">Email address</label><input class="form-input" id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password">New password</label><input class="form-input" id="password" name="password" type="password" required autocomplete="new-password">@error('password')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
            <button class="button-primary w-full" type="submit">Update password</button>
        </form>
    </div>
</section>
@endsection
