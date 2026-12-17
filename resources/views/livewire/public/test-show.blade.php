<x-slot:title>{{ $practiceTest->meta_title ?: $practiceTest->title.' | PAKMCQSBANK' }}</x-slot>
<x-slot:metaDescription>{{ $practiceTest->meta_description ?: ($practiceTest->description ?: 'Practice with '.$practiceTest->title.' on PAKMCQSBANK.') }}</x-slot>
<x-slot:canonicalUrl>{{ route('tests.show', $practiceTest->slug) }}</x-slot>
<section class="container-page py-10 sm:py-14">
    <div class="mx-auto max-w-3xl">
        <a class="text-sm font-semibold text-brand-700" href="{{ route('tests.index') }}">← All tests</a>
        <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
            <div class="flex flex-wrap items-center gap-2"><span class="badge">{{ ucfirst($practiceTest->type) }}</span>@if($practiceTest->examination)<span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">{{ $practiceTest->examination->name }}</span>@endif</div>
            <h1 class="mt-4 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">{{ $practiceTest->title }}</h1>
            <p class="mt-4 leading-7 text-slate-600">{{ $practiceTest->description ?: 'Take this timed practice set and review your results after submission.' }}</p>
            <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-4"><div class="rounded-xl bg-slate-50 p-4"><strong class="block text-xl text-ink-900">{{ $practiceTest->question_count }}</strong><span class="text-xs text-slate-500">questions</span></div><div class="rounded-xl bg-slate-50 p-4"><strong class="block text-xl text-ink-900">{{ $practiceTest->duration_seconds ? intdiv($practiceTest->duration_seconds, 60) : '—' }}</strong><span class="text-xs text-slate-500">minutes</span></div><div class="rounded-xl bg-slate-50 p-4"><strong class="block text-xl text-ink-900">{{ $practiceTest->positive_marks }}</strong><span class="text-xs text-slate-500">per correct</span></div><div class="rounded-xl bg-slate-50 p-4"><strong class="block text-xl text-ink-900">{{ $practiceTest->negative_marks }}</strong><span class="text-xs text-slate-500">per incorrect</span></div></div>
            @if($practiceTest->subjects->isNotEmpty())<div class="mt-6"><p class="text-sm font-bold text-slate-700">Subjects</p><div class="mt-2 flex flex-wrap gap-2">@foreach($practiceTest->subjects as $subject)<span class="badge">{{ $subject->name }}</span>@endforeach</div></div>@endif
            @if($practiceTest->topics->isNotEmpty())<div class="mt-5"><p class="text-sm font-bold text-slate-700">Topics</p><div class="mt-2 flex flex-wrap gap-2">@foreach($practiceTest->topics as $topic)<span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $topic->name }}</span>@endforeach</div></div>@endif
            <div class="mt-7 rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-900"><strong>Before you begin:</strong> Your timer starts when the attempt opens. Answers are checked on the server when you submit. You can review the correct answers after submission.</div>
            <a class="button-primary mt-6 w-full" href="{{ route('tests.attempt', $practiceTest->slug) }}">{{ auth()->check() ? 'Start test' : 'Sign in to start' }}</a>
        </div>
    </div>
</section>
