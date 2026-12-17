<x-slot:metaDescription>Search and practice MCQs for Pakistan’s competitive examinations. Filter questions by subject, examination, and difficulty.</x-slot>

<section class="container-page py-10 sm:py-14">
    <div class="max-w-3xl"><span class="text-sm font-bold uppercase tracking-widest text-brand-700">Question bank</span><h1 class="mt-2 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">Search competitive exam MCQs</h1><p class="mt-3 text-slate-600">Explore published questions by topic, subject, exam, or keyword.</p></div>

    <div class="mt-8 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[minmax(220px,1fr)_210px_210px_180px_auto]">
        <div><label class="form-label" for="mcq-search">Search</label><input class="form-input" id="mcq-search" type="search" wire:model.live.debounce.350ms="q" placeholder="Question or answer text"></div>
        <div><label class="form-label" for="subject-filter">Subject</label><select class="form-input" id="subject-filter" wire:model.live="subject"><option value="">All subjects</option>@foreach($subjects as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
        <div><label class="form-label" for="exam-filter">Examination</label><select class="form-input" id="exam-filter" wire:model.live="exam"><option value="">All exams</option>@foreach($examinations as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
        <div><label class="form-label" for="difficulty-filter">Difficulty</label><select class="form-input" id="difficulty-filter" wire:model.live="difficulty"><option value="">All levels</option><option value="easy">Easy</option><option value="medium">Medium</option><option value="hard">Hard</option></select></div>
        <div class="flex items-end"><button class="button-secondary w-full" type="button" wire:click="clearFilters">Clear</button></div>
    </div>

    <div class="mt-5 flex items-center justify-between text-sm text-slate-500"><p>{{ number_format($mcqs->total()) }} question{{ $mcqs->total() === 1 ? '' : 's' }} found</p><p wire:loading class="font-semibold text-brand-700">Updating results…</p></div>

    <div class="mt-4 grid gap-4">
        @forelse($mcqs as $mcq)
            @php
                $selectedOptionId = $practiceSelections[$mcq->id] ?? null;
                $correctOptionId = $practiceCorrectOptionIds->get($mcq->id);
                $answerIsCorrect = $selectedOptionId !== null && $selectedOptionId === $correctOptionId;
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" wire:key="mcq-{{ $mcq->id }}">
                <div class="flex flex-wrap items-center justify-between gap-3"><div class="flex flex-wrap gap-2"><span class="badge">{{ $mcq->subject?->name ?? 'General' }}</span>@if($mcq->topic)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Unit: {{ $mcq->topic->name }}</span>@endif<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold capitalize text-slate-600">{{ $mcq->difficulty }}</span>@foreach($mcq->examinations as $examination)<span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">{{ $examination->name }}</span>@endforeach</div>
                    @auth<button class="rounded-lg px-3 py-2 text-sm font-semibold {{ in_array($mcq->id, $favoriteIds, true) ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600 hover:bg-rose-50 hover:text-rose-700' }}" type="button" wire:click="toggleFavorite({{ $mcq->id }})">{{ in_array($mcq->id, $favoriteIds, true) ? '♥ Saved' : '♡ Save' }}</button>@else<a class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-600 hover:text-brand-700" href="{{ route('login') }}">Sign in to save</a>@endauth
                </div>
                <a class="mt-4 block rounded focus:outline-none focus:ring-2 focus:ring-brand-500" href="{{ route('mcqs.show', $mcq->slug) }}" aria-label="Open question page: {{ $mcq->plainQuestion() }}"><x-mcq-question :question="$mcq->question" class="text-lg font-bold leading-7 text-ink-900" /></a>
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach($mcq->options as $option)
                        <button type="button" wire:click="selectPracticeAnswer({{ $mcq->id }}, {{ $option->id }})" @disabled($answerIsCorrect) aria-pressed="{{ $selectedOptionId === $option->id ? 'true' : 'false' }}" @class(['flex w-full items-center gap-2 rounded-xl border px-4 py-3 text-left text-sm transition', 'cursor-not-allowed' => $answerIsCorrect, 'border-slate-100 bg-slate-50 text-slate-700 hover:border-brand-300 hover:bg-brand-50' => $selectedOptionId === null, 'border-green-400 bg-green-100 font-semibold text-green-950' => $answerIsCorrect && $option->id === $correctOptionId, 'border-red-400 bg-red-100 font-semibold text-red-950' => $selectedOptionId === $option->id && $option->id !== $correctOptionId])>
                            <strong class="shrink-0 text-brand-700">{{ $option->label }}.</strong><span class="min-w-0 flex-1">{{ $option->text }}</span>
                            @if($answerIsCorrect && $option->id === $correctOptionId)
                                <span class="shrink-0 text-green-600" aria-label="Correct answer"><svg class="size-8" viewBox="0 0 32 32" fill="none" aria-hidden="true"><circle cx="16" cy="16" r="15" fill="currentColor"/><path d="m8.5 16.3 5 5L24 10.8" stroke="white" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="sr-only">Correct answer selected</span></span>
                            @elseif($selectedOptionId === $option->id && ! $answerIsCorrect)
                                <span class="shrink-0 text-red-600" aria-label="Incorrect answer"><svg class="size-8" viewBox="0 0 32 32" fill="none" aria-hidden="true"><circle cx="16" cy="16" r="15" fill="currentColor"/><path d="m10 10 12 12M22 10 10 22" stroke="white" stroke-width="3.5" stroke-linecap="round"/></svg><span class="sr-only">Incorrect answer selected</span></span>
                            @endif
                        </button>
                    @endforeach
                </div>
                @if($selectedOptionId !== null)
                    <p class="mt-3 rounded-xl p-3 text-sm font-bold {{ $answerIsCorrect ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' }}" role="status" aria-live="polite">{{ $answerIsCorrect ? 'Correct Answer!' : 'Incorrect Answer! Try Again.' }}</p>
                @endif
                <div class="mt-4 flex flex-wrap gap-2">@foreach($mcq->tags as $tag)<span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">#{{ $tag->name }}</span>@endforeach</div>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    <button class="button-secondary !px-4 !py-2.5" type="button" wire:click="toggleAnswer({{ $mcq->id }})" aria-expanded="{{ ($answerVisibility[$mcq->id] ?? false) ? 'true' : 'false' }}">{{ ($answerVisibility[$mcq->id] ?? false) ? 'Hide Answer' : 'View Answer' }}</button>
                    <button class="button-secondary !px-4 !py-2.5" type="button" wire:click="toggleExplanation({{ $mcq->id }})" aria-expanded="{{ ($explanationVisibility[$mcq->id] ?? false) ? 'true' : 'false' }}">{{ ($explanationVisibility[$mcq->id] ?? false) ? 'Hide Explanation' : 'Explanation' }}</button>
                </div>
                @if($answerVisibility[$mcq->id] ?? false)
                    <div class="mt-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900" role="status"><strong>Correct answer:</strong> {{ $correctOptions->get($mcq->id)?->label }}. {{ $correctOptions->get($mcq->id)?->text }}</div>
                @endif
                @if($explanationVisibility[$mcq->id] ?? false)
                    <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950"><strong>Explanation:</strong> {{ $explanations->get($mcq->id) ?: 'No explanation has been added for this question yet.' }}</div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-14 text-center"><h2 class="text-lg font-bold text-ink-900">No questions match those filters</h2><p class="mt-2 text-sm text-slate-500">Try another keyword or clear one of the filters.</p><button class="button-secondary mt-5" type="button" wire:click="clearFilters">Clear filters</button></div>
        @endforelse
    </div>

    <div class="mt-7">{{ $mcqs->links() }}</div>
</section>
