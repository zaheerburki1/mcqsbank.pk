@extends('layouts.app')
@section('title', 'Verify your email — PAKMCQSBANK')
@section('content')
<section class="container-page grid min-h-[65vh] place-items-center py-12">
    <div class="card w-full max-w-lg text-center">
        <span class="badge">One quick step</span>
        <h1 class="mt-4 text-3xl font-black tracking-tight text-ink-900">Verify your email</h1>
        <p class="mt-3 text-slate-600">Open the verification link we sent to <strong>{{ auth()->user()->email }}</strong> to unlock your student dashboard and test history.</p>
        @if(session('status'))<p class="mt-4 rounded-xl bg-brand-50 p-3 text-sm font-semibold text-brand-700">{{ session('status') }}</p>@endif
        <form class="mt-6" method="post" action="{{ route('verification.send') }}">@csrf<button class="button-primary" type="submit">Resend verification email</button></form>
    </div>
</section>
@endsection
