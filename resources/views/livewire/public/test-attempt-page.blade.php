<x-slot:title>{{ $practiceTest->title }} | PAKMCQSBANK</x-slot>
<section class="container-page py-8" wire:poll.10s>
    <div class="mx-auto max-w-4xl">
        <div class="sticky top-20 z-20 flex items-center justify-between rounded-2xl border bg-white p-4 shadow-sm">
            <div><p class="text-xs font-bold uppercase tracking-widest text-brand-700">{{ $practiceTest->title }}</p><p class="text-sm text-slate-500">{{ $questions->count() }} questions</p></div>
            @if($attempt->expires_at)<div class="font-mono text-lg font-black" x-data="{remaining: {{ max(0, $attempt->expires_at->timestamp - now()->timestamp) }}, timer:null}" x-init="timer=setInterval(()=>{remaining=Math.max(0,remaining-1);if(!remaining){clearInterval(timer);$wire.submit()}},1000)" x-text="`${Math.floor(remaining/60).toString().padStart(2,'0')}:${(remaining%60).toString().padStart(2,'0')}`">--:--</div>@else<span class="badge">Untimed</span>@endif
        </div>
        <div class="mt-6 space-y-5">
            @foreach($questions as $question)
                @php
                    $selectedOptionId = $question->answer?->attempt_question_option_id;
                    $correctOptionId = $question->options->firstWhere('is_correct_snapshot', true)?->id;
                    $answerIsCorrect = $selectedOptionId !== null && $selectedOptionId === $correctOptionId;
                @endphp
                <article class="rounded-2xl border bg-white p-5 sm:p-7">
                    <div class="text-xs font-bold uppercase tracking-widest text-slate-400">Question {{ $loop->iteration }} <span class="normal-case">· {{ $question->marks_available }} marks</span></div>
                    @if($question->mcq?->topic)<span class="badge mt-2 inline-flex">Unit: {{ $question->mcq->topic->name }}</span>@endif
                    <x-mcq-question :question="$question->question_snapshot" class="mt-3 text-lg font-bold leading-7" />
                    <div class="mt-4 grid gap-2">
                        @foreach($question->options as $option)
                            <button type="button" wire:click="choose({{ $question->id }},{{ $option->id }})" @disabled($answerIsCorrect) aria-pressed="{{ $selectedOptionId === $option->id ? 'true' : 'false' }}" @class(['flex w-full items-center gap-3 rounded-xl border p-4 text-left text-sm transition', 'cursor-not-allowed' => $answerIsCorrect, 'border-slate-200 hover:border-brand-300 hover:bg-slate-50' => $selectedOptionId === null, 'border-green-400 bg-green-100 font-semibold text-green-950' => $answerIsCorrect && $option->id === $correctOptionId, 'border-red-400 bg-red-100 font-semibold text-red-950' => $selectedOptionId === $option->id && $option->id !== $correctOptionId])>
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-white text-xs font-black">{{ $option->label }}</span><span class="min-w-0 flex-1">{{ $option->text_snapshot }}</span>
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
                </article>
            @endforeach
        </div>
        <div class="mt-6 flex justify-end"><button class="button-primary" wire:click="submit" wire:confirm="Submit your test now?">Submit test</button></div>
    </div>
</section>
