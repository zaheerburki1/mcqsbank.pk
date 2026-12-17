<x-slot:metaDescription>Browse Fields and choose an area of study to find its subjects, units, chapters, and competitive exam MCQs.</x-slot>
<x-slot:canonicalUrl>{{ route('subjects.index') }}</x-slot>
<section class="container-page py-10 sm:py-14">
    <nav class="mb-5 text-sm text-slate-500" aria-label="Breadcrumb"><a class="font-semibold text-brand-700 hover:underline" href="{{ route('home') }}">Home</a><span class="mx-2">/</span><span>Subjects</span></nav>
    <div class="flex flex-wrap items-end justify-between gap-5"><div class="max-w-2xl"><span class="text-sm font-bold uppercase tracking-widest text-brand-700">Browse by field</span><h1 class="mt-2 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">Study Fields</h1><p class="mt-3 text-slate-600">Choose a field to explore its subjects, units, and practice questions.</p></div><label class="block w-full sm:max-w-sm"><span class="form-label">Search fields</span><input class="form-input" type="search" wire:model.live.debounce.300ms="q" placeholder="For example, Computer Science"></label></div>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($fields as $field)
            <a class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-500" href="{{ route('fields.show', $field->slug) }}"><div class="flex items-center justify-between gap-3"><h2 class="text-lg font-extrabold text-ink-900 group-hover:text-brand-700">{{ $field->name }}</h2><span class="text-brand-600" aria-hidden="true">→</span></div><p class="mt-4 text-sm font-semibold text-brand-700">{{ number_format($field->subjects_count) }} {{ Str::plural('subject', $field->subjects_count) }}</p></a>
        @empty
            <div class="card text-slate-500 sm:col-span-2 lg:col-span-3">
                @if(trim($q) !== '')
                    No fields match “{{ $q }}”. Try another search.
                @else
                    No study fields are available yet.
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-7">{{ $fields->links() }}</div>
</section>
