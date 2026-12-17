@extends('layouts.app')
@section('title', $mcq->meta_title ?: $plainQuestion.' | PAKMCQSBANK')
@section('meta_description', $mcq->meta_description ?: 'Practice this '.($mcq->subject?->name ?? 'competitive exam').' question: '.$plainQuestion)
@section('canonical_url', route('mcqs.show', $mcq->slug))
@push('seo')
    @php
        $questionSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Quiz',
            'name' => $mcq->meta_title ?: $plainQuestion,
            'url' => route('mcqs.show', $mcq->slug),
            'about' => $mcq->subject?->name,
            'hasPart' => [
                '@type' => 'Question',
                'name' => $plainQuestion,
                'text' => $plainQuestion,
                'eduQuestionType' => 'Multiple choice',
                'answerCount' => $mcq->options->count(),
                'acceptedAnswer' => $correctOption ? [
                    '@type' => 'Answer',
                    'text' => $correctOption->label.'. '.$correctOption->text,
                ] : null,
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($questionSchema) !!}</script>
@endpush
@section('content')
<main class="container-page py-8 sm:py-12">
    <div class="mx-auto max-w-4xl">
        <nav class="mb-5 text-sm text-slate-500" aria-label="Breadcrumb"><a class="font-semibold text-brand-700 hover:underline" href="{{ route('mcqs.index') }}">MCQs</a>@if($mcq->subject)<span class="mx-2">/</span><a class="font-semibold text-brand-700 hover:underline" href="{{ route('subjects.show', $mcq->subject->slug) }}">{{ $mcq->subject->name }}</a>@endif</nav>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="flex flex-wrap gap-2">@if($mcq->subject)<span class="badge">{{ $mcq->subject->name }}</span>@endif @if($mcq->topic)<span class="badge">Unit: {{ $mcq->topic->name }}</span>@endif @foreach($mcq->examinations as $examination)<span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">{{ $examination->name }}</span>@endforeach</div>
            <h1 class="mt-5 text-2xl font-black leading-snug tracking-tight text-ink-900 sm:text-3xl">{{ $plainQuestion }}</h1>
            @if($mcq->subject)<p class="mt-3 text-sm text-slate-600">{{ $mcq->subject->name }} multiple choice question for competitive exam preparation.</p>@endif
            <ol class="mt-6 grid gap-3 sm:grid-cols-2" aria-label="Answer options">@foreach($mcq->options as $option)<li class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-sm leading-6 text-slate-800"><strong class="mr-1 text-brand-700">{{ $option->label }}.</strong>{{ $option->text }}</li>@endforeach</ol>
            @if($correctOption)<details class="mt-5 rounded-xl border border-brand-200 bg-brand-50"><summary class="cursor-pointer px-4 py-3 font-bold text-brand-800">View correct answer and explanation</summary><div class="border-t border-brand-100 px-4 py-4"><p class="font-semibold text-green-800">{{ $correctOption->label }}. {{ $correctOption->text }}</p>@if($mcq->explanation)<div class="mcq-rich-text mt-3 text-sm leading-6 text-slate-700">{!! Illuminate\Support\Str::markdown($mcq->explanation, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>@endif</div></details>@endif
            <div class="mt-6 border-t border-slate-100 pt-5"><a class="button-secondary" href="{{ route('mcqs.index', ['subject' => $mcq->subject_id]) }}">Practice more MCQs</a></div>
        </article>
    </div>
</main>
@endsection
