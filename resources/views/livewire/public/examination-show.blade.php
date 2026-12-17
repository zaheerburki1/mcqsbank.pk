<x-slot:title>{{ $examination->meta_title ?: $examination->name.' MCQs and Tests | PAKMCQSBANK' }}</x-slot>
<x-slot:metaDescription>{{ $examination->meta_description ?: ($examination->description ?: 'Prepare for '.$examination->name.' with practice MCQs and mock tests.') }}</x-slot>
<x-slot:canonicalUrl>{{ route('exams.show', $examination->slug) }}</x-slot>
<section class="container-page py-10 sm:py-14">
    <div class="mb-8"><a class="text-sm font-semibold text-brand-700" href="{{ route('exams.index') }}">← All examinations</a><h1 class="mt-3 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">{{ $examination->name }} practice questions</h1>@if($examination->description)<p class="mt-3 max-w-3xl text-slate-600">{{ $examination->description }}</p>@endif</div>
    <div class="grid gap-4">
        @forelse($mcqs as $mcq)
            <article class="card"><div class="flex flex-wrap gap-2">@if($mcq->subject)<a class="badge" href="{{ route('subjects.show', $mcq->subject->slug) }}">{{ $mcq->subject->name }}</a>@endif@if($mcq->topic)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Unit: {{ $mcq->topic->name }}</span>@endif</div><x-mcq-question :question="$mcq->question" class="mt-4 font-bold leading-7 text-ink-900" /><div class="mt-4 grid gap-2 sm:grid-cols-2">@foreach($mcq->options as $option)<div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700"><strong class="mr-1 text-brand-700">{{ $option->label }}.</strong>{{ $option->text }}</div>@endforeach</div></article>
        @empty
            <div class="card text-slate-500">No published questions for this examination yet.</div>
        @endforelse
    </div>
    <div class="mt-7">{{ $mcqs->links() }}</div>
</section>
