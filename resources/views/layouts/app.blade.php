<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', $metaDescription ?? 'Practice Pakistan competitive exam MCQs, daily quizzes, and mock tests with PAKMCQSBANK.')">
    <meta name="robots" content="@yield('meta_robots', 'index,follow')">
    <link rel="canonical" href="@yield('canonical_url', $canonicalUrl ?? url()->current())">
    @php
        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'PAKMCQSBANK',
            'url' => config('app.url'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('mcqs.index').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($websiteSchema) !!}</script>
    <meta name="theme-color" content="#087f5b">
    <title>@yield('title', $title ?? 'PAKMCQSBANK — Competitive exam preparation')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('seo')
</head>
<body class="min-h-screen">
    <div x-data="{ menuOpen: false }" class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="container-page flex h-16 items-center justify-between gap-5">
                <a class="text-xl font-black tracking-tight text-ink-900" href="{{ route('home') }}">
                    PAKMCQ<span class="text-brand-600">SBANK</span>
                </a>

                <button class="inline-flex size-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 sm:hidden" type="button" aria-label="Toggle navigation" :aria-expanded="menuOpen" @click="menuOpen = ! menuOpen">
                    <span x-show="! menuOpen">☰</span><span x-cloak x-show="menuOpen">×</span>
                </button>

                <nav class="hidden items-center gap-6 text-sm font-semibold text-slate-600 sm:flex" aria-label="Main navigation">
                    <a class="hover:text-brand-700" href="{{ route('home') }}">Home</a>
                    <a class="hover:text-brand-700" href="{{ route('mcqs.index') }}">MCQs</a>
                    <a class="hover:text-brand-700" href="{{ route('subjects.index') }}">Subjects</a>
                    <a class="hover:text-brand-700" href="{{ route('exams.index') }}">Exams</a>
                    <a class="hover:text-brand-700" href="{{ route('tests.index') }}">Mock tests</a>
                    <a class="hover:text-brand-700" href="{{ route('daily-quiz') }}">Daily quiz</a>
                    @auth
                        @if(auth()->user()->isAdmin())
                            <a class="button-secondary !px-4 !py-2.5" href="{{ route('admin.dashboard') }}">Admin</a>
                            <a class="hover:text-brand-700" href="{{ route('admin.tests.index') }}">Manage tests</a>
                            <a class="hover:text-brand-700" href="{{ route('admin.users.index') }}">Users</a>
                        @else
                            <a class="hover:text-brand-700" href="{{ route('student.dashboard') }}">Dashboard</a>
                            <a class="hover:text-brand-700" href="{{ route('student.favorites') }}">Saved MCQs</a>
                            <a class="hover:text-brand-700" href="{{ route('student.profile') }}">Profile</a>
                        @endif
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="text-slate-500 hover:text-rose-600" type="submit">Sign out</button>
                        </form>
                    @else
                        <a class="hover:text-brand-700" href="{{ route('login') }}">Sign in</a>
                        <a class="button-primary !px-4 !py-2.5" href="{{ route('register') }}">Create account</a>
                    @endauth
                </nav>
            </div>

            <nav x-cloak x-show="menuOpen" x-transition class="container-page grid gap-1 border-t border-slate-100 py-3 text-sm font-semibold text-slate-700 sm:hidden" aria-label="Mobile navigation">
                <a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('home') }}">Home</a>
                <a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('mcqs.index') }}">MCQs</a>
                <a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('subjects.index') }}">Subjects</a>
                <a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('exams.index') }}">Exams</a>
                <a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('tests.index') }}">Mock tests</a>
                <a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('daily-quiz') }}">Daily quiz</a>
                @auth
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('student.dashboard') }}">Dashboard</a>
                    @unless(auth()->user()->isAdmin())<a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('student.favorites') }}">Saved MCQs</a>@endunless
                    @unless(auth()->user()->isAdmin())<a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('student.profile') }}">Profile</a>@endunless
                    <form method="post" action="{{ route('logout') }}" class="px-3 py-2">@csrf<button type="submit">Sign out</button></form>
                @else
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('login') }}">Sign in</a>
                    <a class="rounded-lg px-3 py-2 text-brand-700 hover:bg-brand-50" href="{{ route('register') }}">Create account</a>
                @endauth
            </nav>
        </header>

        <main class="flex-1">
            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset
        </main>

        <footer class="mt-16 border-t border-slate-200 bg-white">
            <div class="container-page flex flex-col gap-4 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                <div><strong class="text-ink-900">PAKMCQSBANK</strong><p class="mt-1">Practice with purpose. Prepare with confidence.</p></div>
                <div class="flex gap-5"><a class="hover:text-brand-700" href="{{ route('mcqs.index') }}">Browse MCQs</a><a class="hover:text-brand-700" href="{{ route('exams.index') }}">Browse exams</a></div>
            </div>
        </footer>
    </div>

    @livewireScripts
</body>
</html>
