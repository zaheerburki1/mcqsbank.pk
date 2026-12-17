<x-slot:title>{{ $practiceTest->title }} | PAKMCQSBANK</x-slot>
<section class="container-page py-8" wire:poll.10s>
    <div class="mx-auto max-w-4xl">
        <div class="sticky top-20 z-20 flex items-center justify-between rounded-2xl border bg-white p-4 shadow-sm">
            <div><p class="text-xs font-bold uppercase tracking-widest text-brand-700">{{ $practiceTest->title }}</p><p class="text-sm text-slate-500">{{ $questions->count() }} questions</p></div>
            @if($attempt->expires_at)<div class="font-mono text-lg font-black" x-data="{remaining: {{ max(0, $attempt->expires_at->timestamp - now()->timestamp) }}, timer:null}" x-init="timer=setInterval(()=>{remaining=Math.max(0,remaining-1);if(!remaining){clearInterval(timer);$wire.submit()}},1000)" x-text="`${Math.floor(remaining/60).toString().padStart(2,'0')}:${(remaining%60).toString().padStart(2,'0')}`">--:--</div>@else<span class="badge">Untimed</span>@endif
        </div>
        <div class="mt-6 space-y-5">
            @foreach($questions as $question)
                <article class="rounded-2xl border bg-white p-5 sm:p-7"><div class="text-xs font-bold uppercase tracking-widest text-slate-400">Question {{ $loop->iteration }} <span class="normal-case">· {{ $question->marks_available }} marks</span></div><h2 class="mt-3 text-lg font-bold leading-7">{{ $question->question_snapshot }}</h2><div class="mt-4 grid gap-2">
                    @foreach($question->options as $option)
                        <button type="button" wire:click="choose({{ $question->id }},{{ $option->id }})" @class(['flex w-full items-start gap-3 rounded-xl border p-4 text-left text-sm transition', 'border-brand-500 bg-brand-50 text-brand-900' => $question->answer?->attempt_question_option_id === $option->id, 'border-slate-200 hover:border-brand-300 hover:bg-slate-50' => $question->answer?->attempt_question_option_id !== $option->id])><span class="grid size-7 shrink-0 place-items-center rounded-full bg-white text-xs font-black">{{ $option->label }}</span><span>{{ $option->text_snapshot }}</span></button>
                    @endforeach
                </div></article>
            @endforeach
        </div>
        <div class="mt-6 flex justify-end"><button class="button-primary" wire:click="submit" wire:confirm="Submit your test now?">Submit test</button></div>
    </div>
</section>
