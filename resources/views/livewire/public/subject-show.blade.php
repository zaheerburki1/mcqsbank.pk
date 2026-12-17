<x-slot:title>{{ $subject->meta_title ?: $subject->name.' MCQs | PAKMCQSBANK' }}</x-slot>
<x-slot:metaDescription>{{ $subject->meta_description ?: ($subject->description ?: 'Practice '.$subject->name.' questions for competitive examinations in Pakistan.') }}</x-slot>
<x-slot:canonicalUrl>{{ route('subjects.show', $subject->slug) }}</x-slot>
<section class="container-page py-10 sm:py-14">
    <div class="mb-8"><a class="text-sm font-semibold text-brand-700" href="{{ route('subjects.index') }}">← All subjects</a><h1 class="mt-3 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">{{ $subject->name }} MCQs</h1>@if($subject->description)<p class="mt-3 max-w-3xl text-slate-600">{{ $subject->description }}</p>@endif</div>
    <div class="grid gap-4">
        @forelse($mcqs as $mcq)
            <article class="card"><div class="flex flex-wrap gap-2">@if($mcq->topic)<a class="badge" href="#">{{ $mcq->topic->name }}</a>@endif@foreach($mcq->examinations as $examination)<span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">{{ $examination->name }}</span>@endforeach</div><x-mcq-question :question="$mcq->question" class="mt-4 font-bold leading-7 text-ink-900" /><div class="mt-4 grid gap-2 sm:grid-cols-2">@foreach($mcq->options as $option)<div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700"><strong class="mr-1 text-brand-700">{{ $option->label }}.</strong>{{ $option->text }}</div>@endforeach</div></article>
        @empty
            <div class="card text-slate-500">No published questions in this subject yet.</div>
        @endforelse
    </div>
    <div class="mt-7">{{ $mcqs->links() }}</div>
</section>
