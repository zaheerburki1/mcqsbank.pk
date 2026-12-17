<x-slot:title>{{ $topic->meta_title ?: $topic->name.' MCQs | '.$subject->name.' | PAKMCQSBANK' }}</x-slot>
<x-slot:metaDescription>{{ $topic->meta_description ?: ($topic->description ?: 'Practice '.$subject->name.' MCQs about '.$topic->name.' for competitive examinations.') }}</x-slot>
<x-slot:canonicalUrl>{{ route('units.show', [$subject->slug, $topic->slug]) }}</x-slot>
<section class="container-page py-10 sm:py-14">
    <nav class="mb-5 flex flex-wrap items-center gap-y-1 text-sm text-slate-500" aria-label="Breadcrumb"><a class="font-semibold text-brand-700 hover:underline" href="{{ route('home') }}">Home</a><span class="mx-2">/</span><a class="font-semibold text-brand-700 hover:underline" href="{{ route('subjects.index') }}">Fields</a>@if($subject->field)<span class="mx-2">/</span><a class="font-semibold text-brand-700 hover:underline" href="{{ route('fields.show', $subject->field->slug) }}">{{ $subject->field->name }}</a>@endif<span class="mx-2">/</span><a class="font-semibold text-brand-700 hover:underline" href="{{ route('subjects.show', $subject->slug) }}">{{ $subject->name }}</a><span class="mx-2">/</span><span>{{ $topic->name }}</span></nav>
    <div class="flex flex-wrap items-end justify-between gap-5"><div class="max-w-2xl"><a class="text-sm font-semibold text-brand-700 hover:underline" href="{{ route('subjects.show', $subject->slug) }}">← Back to {{ $subject->name }}</a><p class="mt-4 text-sm font-bold uppercase tracking-widest text-brand-700">Unit</p><h1 class="mt-2 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">{{ $topic->name }} MCQs</h1><p class="mt-3 text-slate-600">Practice questions from {{ $subject->name }}: {{ $topic->name }}.</p><p class="mt-2 text-sm font-semibold text-brand-700">{{ number_format($mcqs->total()) }} {{ Str::plural('question', $mcqs->total()) }}</p></div><label class="block w-full sm:max-w-sm"><span class="form-label">Search questions</span><input class="form-input" type="search" wire:model.live.debounce.300ms="q" placeholder="Search this unit"></label></div>
    <div class="mt-8 space-y-4">
        @forelse($mcqs as $mcq)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><div class="mb-3"><span class="badge">Unit: {{ $topic->name }}</span></div><a class="block rounded focus:outline-none focus:ring-2 focus:ring-brand-500" href="{{ route('mcqs.show', $mcq->slug) }}"><x-mcq-question :question="$mcq->question" class="font-bold leading-7 text-ink-900" /></a><div class="mt-4 grid gap-2 sm:grid-cols-2">@foreach($mcq->options as $option)<div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700"><strong class="mr-1 text-brand-700">{{ $option->label }}.</strong>{{ $option->text }}</div>@endforeach</div><div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">@if($mcq->examinations->isNotEmpty())<div class="flex flex-wrap gap-2">@foreach($mcq->examinations as $exam)<span class="badge">{{ $exam->name }}</span>@endforeach</div>@endif<a class="text-sm font-semibold text-brand-700 hover:underline" href="{{ route('mcqs.show', $mcq->slug) }}">Open question →</a></div></article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center"><h2 class="text-lg font-bold text-ink-900">
                @if(trim($q) !== '')
                    No matching questions
                @else
                    No published questions yet
                @endif
            </h2><p class="mt-2 text-sm text-slate-500">
                @if(trim($q) !== '')
                    Try another search term.
                @else
                    Questions for this unit will appear here when published.
                @endif
            </p></div>
        @endforelse
    </div>
    <div class="mt-7">{{ $mcqs->links() }}</div>
</section>
