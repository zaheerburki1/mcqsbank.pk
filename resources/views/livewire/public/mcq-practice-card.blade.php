<article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @if($mcq->subject)<a class="badge" href="{{ route('subjects.show', $mcq->subject->slug) }}">{{ $mcq->subject->name }}</a>@else<span class="badge">General</span>@endif
            @if($mcq->topic && $mcq->subject)<a class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:text-brand-700" href="{{ route('units.show', [$mcq->subject->slug, $mcq->topic->slug]) }}">Unit: {{ $mcq->topic->name }}</a>@elseif($mcq->topic)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Unit: {{ $mcq->topic->name }}</span>@endif
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold capitalize text-slate-600">{{ $mcq->difficulty }}</span>
            @foreach($mcq->examinations as $examination)<span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">{{ $examination->name }}</span>@endforeach
        </div>
        @auth
            <button class="rounded-lg px-3 py-2 text-sm font-semibold {{ $isFavorite ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600 hover:bg-rose-50 hover:text-rose-700' }}" type="button" wire:click="toggleFavorite" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">{{ $isFavorite ? '♥ Saved' : '♡ Save' }}</button>
        @else
            <a class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-600 hover:text-brand-700" href="{{ route('login') }}">Sign in to save</a>
        @endauth
    </div>

    <a class="mt-4 block rounded focus:outline-none focus:ring-2 focus:ring-brand-500" href="{{ route('mcqs.show', $mcq->slug) }}" aria-label="Open question page: {{ $mcq->plainQuestion() }}"><x-mcq-question :question="$mcq->question" class="text-lg font-bold leading-7 text-ink-900" /></a>

    <div class="mt-4 grid gap-2 sm:grid-cols-2">
        @foreach($mcq->options as $option)
            @php($isSelected = $selectedOptionId === $option->id)
            <button type="button" wire:click="selectAnswer({{ $option->id }})" @disabled($answerIsCorrect) aria-pressed="{{ $isSelected ? 'true' : 'false' }}" @class(['flex w-full items-center gap-2 rounded-xl border px-4 py-3 text-left text-sm transition', 'cursor-not-allowed' => $answerIsCorrect, 'border-slate-100 bg-slate-50 text-slate-700 hover:border-brand-300 hover:bg-brand-50' => $selectedOptionId === null, 'border-green-400 bg-green-100 font-semibold text-green-950' => $answerIsCorrect && $isSelected, 'border-red-400 bg-red-100 font-semibold text-red-950' => $isSelected && ! $answerIsCorrect])>
                <strong class="shrink-0 text-brand-700">{{ $option->label }}.</strong><span class="min-w-0 flex-1">{{ $option->text }}</span>
                @if($answerIsCorrect && $isSelected)
                    <span class="shrink-0 text-green-600" aria-label="Correct answer"><svg class="size-8" viewBox="0 0 32 32" fill="none" aria-hidden="true"><circle cx="16" cy="16" r="15" fill="currentColor"/><path d="m8.5 16.3 5 5L24 10.8" stroke="white" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="sr-only">Correct answer selected</span></span>
                @elseif($isSelected && ! $answerIsCorrect)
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
        <button class="button-secondary !px-4 !py-2.5" type="button" wire:click="toggleAnswer" aria-expanded="{{ $answerVisible ? 'true' : 'false' }}">{{ $answerVisible ? 'Hide Answer' : 'View Answer' }}</button>
        <button class="button-secondary !px-4 !py-2.5" type="button" wire:click="toggleExplanation" aria-expanded="{{ $explanationVisible ? 'true' : 'false' }}">{{ $explanationVisible ? 'Hide Explanation' : 'Explanation' }}</button>
    </div>
    @if($answerVisible && $correctOption)
        <div class="mt-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900" role="status"><strong>Correct answer:</strong> {{ $correctOption->label }}. {{ $correctOption->text }}</div>
    @endif
    @if($explanationVisible)
        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950"><strong>Explanation:</strong> {{ $mcq->explanation ?: 'No explanation has been added for this question yet.' }}</div>
    @endif
</article>
