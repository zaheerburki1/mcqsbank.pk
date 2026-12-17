<x-slot:metaDescription>Build confidence for CSS, PMS, FPSC, KPPSC, PPSC, NTS, and ETEA with searchable MCQs, daily quizzes, and timed mock examinations.</x-slot>

<div>
<section class="overflow-hidden bg-gradient-to-br from-brand-50 via-white to-sky-50">
    <div class="container-page grid items-center gap-12 py-16 sm:py-20 lg:grid-cols-[1.15fr_.85fr] lg:py-24">
        <div>
            <span class="badge">Pakistanâ€™s competitive exam practice hub</span>
            <h1 class="mt-6 max-w-3xl text-4xl font-black leading-tight tracking-tight text-ink-900 sm:text-5xl lg:text-6xl">Prepare smarter.<br><span class="text-brand-600">Perform with confidence.</span></h1>
            <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600">Practice high-quality questions for CSS, PMS, FPSC, KPPSC, PPSC, NTS, ETEA, and other recruitment examinations.</p>
            <form class="mt-8 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-2 shadow-lg shadow-slate-900/5 sm:flex-row" wire:submit="searchQuestions">
                <label class="sr-only" for="home-search">Search MCQs</label>
                <input class="min-w-0 flex-1 border-0 px-4 py-3 text-base outline-none focus:ring-0" id="home-search" type="search" wire:model="search" placeholder="Search questions, subjects, or topicsâ€¦">
                <button class="button-primary shrink-0" type="submit">Search MCQs</button>
            </form>
            <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-500"><span><strong class="text-ink-900">{{ number_format($questionCount) }}</strong> published questions</span><span>Free practice tools</span><span>Results saved to your account</span></div>
        </div>
        <div class="relative hidden lg:block">
            <div class="absolute -inset-8 rounded-full bg-brand-100/70 blur-3xl"></div>
            <div class="relative rounded-[2rem] border border-white bg-white p-7 shadow-2xl shadow-slate-900/10">
                <div class="flex items-center justify-between"><div><span class="text-xs font-bold uppercase tracking-wider text-brand-700">Daily challenge</span><h2 class="mt-2 text-2xl font-black text-ink-900">One day. One step forward.</h2></div><span class="grid size-12 place-items-center rounded-2xl bg-brand-50 text-2xl">âœ¦</span></div>
                <p class="mt-3 text-sm leading-6 text-slate-500">Build a consistent study routine with a short timed quiz every day.</p>
                <div class="mt-6 grid grid-cols-3 gap-3"><div class="rounded-xl bg-slate-50 p-3 text-center"><strong class="block text-xl text-ink-900">{{ $dailyQuiz?->practiceTest?->question_count ?? 10 }}</strong><span class="text-xs text-slate-500">questions</span></div><div class="rounded-xl bg-slate-50 p-3 text-center"><strong class="block text-xl text-ink-900">{{ intdiv($dailyQuiz?->practiceTest?->duration_seconds ?? 600, 60) }}</strong><span class="text-xs text-slate-500">minutes</span></div><div class="rounded-xl bg-slate-50 p-3 text-center"><strong class="block text-xl text-ink-900">{{ $dailyQuiz?->practiceTest?->negative_marks ?? '0.25' }}</strong><span class="text-xs text-slate-500">negative mark</span></div></div>
                <a class="button-primary mt-6 w-full" href="{{ route('daily-quiz') }}">Take todayâ€™s quiz</a>
            </div>
        </div>
    </div>
</section>

<section class="bg-white py-14 sm:py-16">
    <div class="container-page">
        <div class="mb-7 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><span class="text-sm font-bold uppercase tracking-widest text-brand-700">Learn by subject</span><h2 class="mt-2 text-3xl font-black tracking-tight text-ink-900">Build strong fundamentals</h2></div><a class="font-semibold text-brand-700 hover:text-brand-800" href="{{ route('subjects.index') }}">All subjects <span aria-hidden="true">â†’</span></a></div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($fields as $field)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <a class="text-lg font-extrabold text-ink-900 hover:text-brand-700" href="{{ route('fields.show', $field->slug) }}">{{ $field->name }}</a>
                        <span class="shrink-0 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-700">{{ number_format($field->subjects_count) }} {{ \Illuminate\Support\Str::plural('subject', $field->subjects_count) }}</span>
                    </div>
                    @if($field->subjects->isNotEmpty())
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach($field->subjects as $subject)
                                <a class="rounded-full border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800" href="{{ route('subjects.show', $subject->slug) }}">{{ $subject->name }} <span class="ml-1 text-slate-400">{{ number_format($subject->mcqs_count) }}</span></a>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 text-sm text-slate-500">No subjects have been added yet.</p>
                    @endif
                </article>
            @empty
                <p class="text-slate-500 sm:col-span-2 lg:col-span-3">Fields and subjects will appear here as the catalog grows.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="container-page py-14 sm:py-16">
    <div class="mb-7 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><span class="text-sm font-bold uppercase tracking-widest text-brand-700">Popular examinations</span><h2 class="mt-2 text-3xl font-black tracking-tight text-ink-900">Choose your target</h2></div><a class="font-semibold text-brand-700 hover:text-brand-800" href="{{ route('exams.index') }}">All exams <span aria-hidden="true">â†’</span></a></div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @forelse($examinations as $examination)
            <a class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-md" href="{{ route('exams.show', $examination->slug) }}"><div class="flex items-start justify-between gap-3"><h3 class="text-lg font-extrabold text-ink-900 group-hover:text-brand-700">{{ $examination->name }}</h3><span class="rounded-lg bg-brand-50 px-2 py-1 text-xs font-bold text-brand-700">Exam</span></div><p class="mt-2 text-sm text-slate-500">{{ number_format($examination->mcqs_count) }} practice questions</p></a>
        @empty
            <div class="card text-slate-500 sm:col-span-2 lg:col-span-4">Examination collections are being prepared.</div>
        @endforelse
    </div>
</section>



<section class="container-page py-14 sm:py-16">
    <div class="mb-7 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><span class="text-sm font-bold uppercase tracking-widest text-brand-700">Practice under time</span><h2 class="mt-2 text-3xl font-black tracking-tight text-ink-900">Mock tests and quizzes</h2></div><a class="font-semibold text-brand-700 hover:text-brand-800" href="{{ route('tests.index') }}">Browse tests <span aria-hidden="true">â†’</span></a></div>
    <div class="grid gap-5 md:grid-cols-3">
        @forelse($popularTests as $test)
            <article class="card flex flex-col"><div class="flex items-center justify-between gap-3"><span class="badge">{{ ucfirst($test->type) }}</span><span class="text-xs font-semibold text-slate-400">{{ number_format($test->attempts_count) }} attempts</span></div><h3 class="mt-4 text-xl font-extrabold text-ink-900">{{ $test->title }}</h3><p class="mt-2 flex-1 text-sm leading-6 text-slate-500">{{ $test->description ?: 'Timed practice to help you prepare with confidence.' }}</p><div class="mt-5 flex items-center justify-between text-xs font-semibold text-slate-500"><span>{{ $test->question_count }} questions</span><span>{{ $test->duration_seconds ? intdiv($test->duration_seconds, 60).' min' : 'Untimed' }}</span><span>{{ $test->examination?->name ?? 'General' }}</span></div><a class="button-secondary mt-5 w-full" href="{{ route('tests.show', $test->slug) }}">View test</a></article>
        @empty
            <div class="card text-slate-500 md:col-span-3">Practice tests are being prepared. Browse MCQs to get started.</div>
        @endforelse
    </div>
</section>

<section class="container-page pb-10 sm:pb-16">
    <div class="mb-7 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><span class="text-sm font-bold uppercase tracking-widest text-brand-700">Fresh from the question bank</span><h2 class="mt-2 text-3xl font-black tracking-tight text-ink-900">Latest MCQs</h2></div><a class="font-semibold text-brand-700 hover:text-brand-800" href="{{ route('mcqs.index') }}">Explore all MCQs <span aria-hidden="true">â†’</span></a></div>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse($latestMcqs as $mcq)
            <livewire:public-site.mcq-practice-card :mcq="$mcq" :is-favorite="in_array($mcq->id, $favoriteIds, true)" :key="'home-mcq-'.$mcq->id" />
        @empty
            <div class="card text-slate-500 md:col-span-2">New practice questions will be added soon.</div>
        @endforelse
    </div>
</section>
</div>
