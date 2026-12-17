<x-slot:title>{{ $field->meta_title ?: $field->name.' Subjects and MCQs | PAKMCQSBANK' }}</x-slot>
<x-slot:metaDescription>{{ $field->meta_description ?: ($field->description ?: 'Browse '.$field->name.' subjects and prepare with focused competitive examination questions.') }}</x-slot>
<x-slot:canonicalUrl>{{ route('fields.show', $field->slug) }}</x-slot>
<section class="container-page py-10 sm:py-14">
    <nav class="mb-5 text-sm text-slate-500" aria-label="Breadcrumb"><a class="font-semibold text-brand-700 hover:underline" href="{{ route('home') }}">Home</a><span class="mx-2">/</span><a class="font-semibold text-brand-700 hover:underline" href="{{ route('subjects.index') }}">Fields</a><span class="mx-2">/</span><span>{{ $field->name }}</span></nav>
    <div class="flex flex-wrap items-end justify-between gap-5"><div class="max-w-2xl"><a class="text-sm font-semibold text-brand-700 hover:underline" href="{{ route('subjects.index') }}">← Back to all fields</a><p class="mt-4 text-sm font-bold uppercase tracking-widest text-brand-700">Field</p><h1 class="mt-2 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">{{ $field->name }}</h1>@if($field->description)<p class="mt-3 text-slate-600">{{ $field->description }}</p>@endif</div><label class="block w-full sm:max-w-sm"><span class="form-label">Search subjects</span><input class="form-input" type="search" wire:model.live.debounce.300ms="q" placeholder="Search {{ $field->name }}"></label></div>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($subjects as $subject)
            <a class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-500" href="{{ route('subjects.show', $subject->slug) }}"><div class="flex items-center justify-between gap-3"><h2 class="text-lg font-extrabold text-ink-900 group-hover:text-brand-700">{{ $subject->name }}</h2><span class="text-brand-600" aria-hidden="true">→</span></div><p class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-sm font-semibold text-brand-700"><span>{{ number_format($subject->topics_count) }} {{ Str::plural('unit / chapter', $subject->topics_count) }}</span><span>{{ number_format($subject->mcqs_count) }} {{ Str::plural('question', $subject->mcqs_count) }}</span></p></a>
        @empty
            <div class="card text-slate-500 sm:col-span-2 lg:col-span-3">
                @if(trim($q) !== '')
                    No subjects in {{ $field->name }} match “{{ $q }}”.
                @else
                    No subjects have been added to {{ $field->name }} yet.
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-7">{{ $subjects->links() }}</div>
</section>
