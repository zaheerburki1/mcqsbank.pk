<x-slot:metaDescription>Explore Pakistan recruitment and competitive examinations including CSS, PMS, FPSC, KPPSC, PPSC, NTS, and ETEA.</x-slot>
<section class="container-page py-12 sm:py-16">
    <div class="max-w-2xl"><span class="text-sm font-bold uppercase tracking-widest text-brand-700">Prepare for your next exam</span><h1 class="mt-2 text-4xl font-black tracking-tight text-ink-900">Examinations</h1><p class="mt-3 text-slate-600">Explore question collections and mock tests organized around Pakistan’s competitive and recruitment examinations.</p></div>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($examinations as $examination)
            <a class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md" href="{{ route('exams.show', $examination->slug) }}"><div class="flex items-center justify-between gap-3"><h2 class="text-xl font-extrabold text-ink-900 group-hover:text-brand-700">{{ $examination->name }}</h2><span class="text-brand-600">→</span></div><p class="mt-3 text-sm text-slate-600">{{ $examination->description ?: 'Practice questions and tests for '.$examination->name.'.' }}</p><p class="mt-5 text-sm font-semibold text-brand-700">{{ number_format($examination->mcqs_count) }} questions</p></a>
        @empty
            <div class="card text-slate-500 sm:col-span-2 lg:col-span-3">Exam collections are being prepared.</div>
        @endforelse
    </div>
</section>
