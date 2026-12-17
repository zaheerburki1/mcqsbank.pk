<x-slot:metaDescription>Browse subject-wise practice questions for Pakistan’s competitive examinations.</x-slot>
<section class="container-page py-12 sm:py-16">
    <div class="max-w-2xl"><span class="text-sm font-bold uppercase tracking-widest text-brand-700">Study by subject</span><h1 class="mt-2 text-4xl font-black tracking-tight text-ink-900">Subjects</h1><p class="mt-3 text-slate-600">Choose a subject to find focused practice questions and build confidence step by step.</p></div>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($subjects as $subject)
            <a class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md" href="{{ route('subjects.show', $subject->slug) }}"><div class="flex items-center justify-between gap-3"><h2 class="text-lg font-extrabold text-ink-900 group-hover:text-brand-700">{{ $subject->name }}</h2><span class="text-brand-600">→</span></div><p class="mt-2 text-sm text-slate-500">{{ $subject->field?->name ?? 'General' }}</p><p class="mt-4 text-sm font-semibold text-brand-700">{{ number_format($subject->mcqs_count) }} questions</p></a>
        @empty
            <div class="card text-slate-500 sm:col-span-2 lg:col-span-3">Subject collections are being prepared.</div>
        @endforelse
    </div>
</section>
