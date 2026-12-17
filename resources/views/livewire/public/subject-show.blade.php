<x-slot:title>{{ $subject->meta_title ?: $subject->name.' Units and Chapters | PAKMCQSBANK' }}</x-slot>
<x-slot:metaDescription>{{ $subject->meta_description ?: ($subject->description ?: 'Browse '.$subject->name.' units and chapters, then practice related competitive exam MCQs.') }}</x-slot>
<x-slot:canonicalUrl>{{ route('subjects.show', $subject->slug) }}</x-slot>
<section class="container-page py-10 sm:py-14">
    <nav class="mb-5 text-sm text-slate-500" aria-label="Breadcrumb"><a class="font-semibold text-brand-700 hover:underline" href="{{ route('home') }}">Home</a><span class="mx-2">/</span><a class="font-semibold text-brand-700 hover:underline" href="{{ route('subjects.index') }}">Fields</a>@if($subject->field)<span class="mx-2">/</span><a class="font-semibold text-brand-700 hover:underline" href="{{ route('fields.show', $subject->field->slug) }}">{{ $subject->field->name }}</a>@endif<span class="mx-2">/</span><span>{{ $subject->name }}</span></nav>
    <div class="flex flex-wrap items-end justify-between gap-5"><div class="max-w-2xl"><a class="text-sm font-semibold text-brand-700 hover:underline" href="{{ $subject->field ? route('fields.show', $subject->field->slug) : route('subjects.index') }}">← Back to {{ $subject->field?->name ?? 'fields' }}</a><h1 class="mt-3 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">{{ $subject->name }}</h1>@if($subject->description)<p class="mt-3 text-slate-600">{{ $subject->description }}</p>@endif<p class="mt-3 text-sm font-semibold text-brand-700">{{ number_format($publishedQuestionsCount) }} practice {{ Str::plural('question', $publishedQuestionsCount) }}</p></div><label class="block w-full sm:max-w-sm"><span class="form-label">Search units and chapters</span><input class="form-input" type="search" wire:model.live.debounce.300ms="q" placeholder="Search {{ $subject->name }}"></label></div>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($units as $unit)
            <a class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-500" href="{{ route('units.show', [$subject->slug, $unit->slug]) }}"><div class="flex items-center justify-between gap-3"><h2 class="text-lg font-extrabold text-ink-900 group-hover:text-brand-700">{{ $unit->name }}</h2><span class="text-brand-600" aria-hidden="true">→</span></div><p class="mt-4 text-sm font-semibold text-brand-700">{{ number_format($unit->mcqs_count) }} {{ Str::plural('question', $unit->mcqs_count) }}</p></a>
        @empty
            <div class="card text-slate-500 sm:col-span-2 lg:col-span-3">
                @if(trim($q) !== '')
                    No units or chapters match “{{ $q }}”.
                @else
                    There are no units or chapters in this subject yet.
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-7">{{ $units->links() }}</div>
</section>
