@extends('layouts.app')
@section('title', ($mcq->exists ? 'Edit' : 'Add').' MCQ | PAKMCQSBANK')
@section('content')
@php
    $savedOptions = $mcq->options->keyBy('label');
    $optionValues = collect(['A', 'B', 'C', 'D'])->map(fn ($label, $index) => old('options.'.$index.'.text', $savedOptions->get($label)?->text ?? ''))->all();
    $selectedCorrectIndex = old('correct_index', $mcq->options->search(fn ($option) => $option->is_correct) !== false ? $mcq->options->search(fn ($option) => $option->is_correct) : 0);
@endphp
<main class="container-page py-8 sm:py-10">
    <div class="mx-auto max-w-7xl">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><a class="text-sm font-semibold text-brand-700" href="{{ route('admin.mcqs.index') }}">← Admin MCQs</a><p class="mt-3 text-xs font-bold uppercase tracking-[.18em] text-brand-700">Question bank</p><h1 class="mt-2 text-3xl font-black tracking-tight text-ink-900 sm:text-4xl">{{ $mcq->exists ? 'Edit MCQ' : 'Add MCQs' }}</h1><p class="mt-2 max-w-2xl text-slate-600">Organize a question, add four choices, mark the answer, and preview it before saving.</p></div>
            <a class="button-secondary" href="{{ route('admin.mcqs.index') }}">View question bank</a>
        </div>

        @if(session('status'))<div class="mt-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><p class="font-bold">Please review the following:</p><ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        @unless($mcq->exists)
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div><h2 class="font-bold text-ink-900">Need a new classification?</h2><p class="mt-1 text-sm text-slate-500">Create Fields, Subjects, and Units / Chapters here without leaving this page.</p></div>
                <div class="mt-4 grid gap-3 lg:grid-cols-3">
                    <details class="rounded-xl border border-slate-200 p-4"><summary class="cursor-pointer text-sm font-bold text-brand-700">＋ Add Field</summary><form class="mt-4 space-y-3" method="post" action="{{ route('admin.mcqs.taxonomy.fields') }}">@csrf<label class="block text-sm font-medium">Field name<input class="form-input mt-1" name="name" placeholder="Computer Science" required maxlength="120"></label><button class="button-secondary w-full">Create and select Field</button></form></details>
                    <details class="rounded-xl border border-slate-200 p-4"><summary class="cursor-pointer text-sm font-bold text-brand-700">＋ Add Subject</summary><form class="mt-4 space-y-3" method="post" action="{{ route('admin.mcqs.taxonomy.subjects') }}">@csrf<label class="block text-sm font-medium">Parent Field<select class="form-input mt-1" name="field_id" required><option value="">Choose Field</option>@foreach($fields as $field)<option value="{{ $field->id }}" @selected($selectedFieldId==$field->id)>{{ $field->name }}</option>@endforeach</select></label><label class="block text-sm font-medium">Subject name<input class="form-input mt-1" name="name" placeholder="Database" required maxlength="120"></label><button class="button-secondary w-full">Create and select Subject</button></form></details>
                    <details class="rounded-xl border border-slate-200 p-4"><summary class="cursor-pointer text-sm font-bold text-brand-700">＋ Add Unit / Chapter</summary><form class="mt-4 space-y-3" method="post" action="{{ route('admin.mcqs.taxonomy.units') }}">@csrf<label class="block text-sm font-medium">Parent Field<select class="form-input mt-1" name="field_id" required><option value="">Choose Field</option>@foreach($fields as $field)<option value="{{ $field->id }}" @selected($selectedFieldId==$field->id)>{{ $field->name }}</option>@endforeach</select></label><label class="block text-sm font-medium">Parent Subject<select class="form-input mt-1" name="subject_id" required><option value="">Choose Subject</option>@foreach($subjects as $subject)<option value="{{ $subject->id }}" @selected($selectedSubjectId==$subject->id)>{{ $subject->field?->name }} — {{ $subject->name }}</option>@endforeach</select></label><label class="block text-sm font-medium">Unit / Chapter name<input class="form-input mt-1" name="name" placeholder="Normalization" required maxlength="120"></label><button class="button-secondary w-full">Create and select Unit</button></form></details>
                </div>
            </section>
        @endunless

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]" x-data="{
            question: @js((string) old('question', $mcq->question ?? '')),
            optionValues: @js($optionValues),
            correctIndex: @js((string) $selectedCorrectIndex),
            seoSlug: @js((string) old('slug', $mcq->slug ?? '')),
            slugManuallyEdited: @js((bool) old('slug', $mcq->slug ?? '')),
            seoTitle: @js((string) old('meta_title', $mcq->meta_title ?? '')),
            seoDescription: @js((string) old('meta_description', $mcq->meta_description ?? '')),
            subjectName: @js((string) $subjects->firstWhere('id', $selectedSubjectId)?->name),
            slugify(value) { return value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 180); },
            plainQuestion() { return this.question.replace(/[*_#>~]/g, '').replace(/\s+/g, ' ').trim(); },
            generatedTitle() { const text = this.plainQuestion(); return (text.length > 46 ? text.slice(0, 43) + '...' : text || 'Your question') + ' | PAKMCQSBANK'; },
            formatQuestion(marker) {
                const field = this.$refs.question;
                const start = field.selectionStart;
                const end = field.selectionEnd;
                const selected = this.question.slice(start, end) || 'text';
                this.question = this.question.slice(0, start) + marker + selected + marker + this.question.slice(end);
                this.$nextTick(() => { field.focus(); field.setSelectionRange(start + marker.length, start + marker.length + selected.length); });
            }
        }">
            <form class="space-y-6" id="mcq-form" method="post" action="{{ $mcq->exists ? route('admin.mcqs.update', $mcq) : route('admin.mcqs.store') }}">
                @csrf @if($mcq->exists)@method('PUT')@endif

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div class="flex items-start gap-3"><span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 font-black text-brand-700">1</span><div><h2 class="text-lg font-bold text-ink-900">Question details</h2><p class="mt-1 text-sm text-slate-500">Choose where this question belongs and write it clearly.</p></div></div>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <label class="block text-sm font-semibold text-slate-700">Field <span class="text-red-600">*</span><select class="form-input mt-1.5" id="field-select" name="field_id" required><option value="">Choose Field</option>@foreach($fields as $field)<option value="{{ $field->id }}" @selected($selectedFieldId==$field->id)>{{ $field->name }}</option>@endforeach</select>@error('field_id')<span class="form-error">{{ $message }}</span>@enderror</label>
                        <label class="block text-sm font-semibold text-slate-700">Subject <span class="text-red-600">*</span><select class="form-input mt-1.5" id="subject-select" name="subject_id" required @change="subjectName = $event.target.selectedOptions[0]?.text || ''"><option value="">Choose Subject</option>@foreach($subjects as $subject)<option value="{{ $subject->id }}" data-field="{{ $subject->field_id }}" @selected($selectedSubjectId==$subject->id)>{{ $subject->name }}</option>@endforeach</select>@error('subject_id')<span class="form-error">{{ $message }}</span>@enderror</label>
                        <label class="block text-sm font-semibold text-slate-700">Unit / Chapter <span class="text-red-600">*</span><select class="form-input mt-1.5" id="topic-select" name="topic_id" required><option value="">Choose Unit / Chapter</option>@foreach($units as $unit)<option value="{{ $unit->id }}" data-subject="{{ $unit->subject_id }}" @selected($selectedTopicId==$unit->id)>{{ $unit->name }}</option>@endforeach</select>@error('topic_id')<span class="form-error">{{ $message }}</span>@enderror</label>
                    </div>
                    <label class="mt-5 block text-sm font-semibold text-slate-700" for="question-input">Question <span class="text-red-600">*</span></label>
                    <div class="mt-1.5 flex flex-wrap gap-2" aria-label="Question formatting tools"><button class="rounded-lg border px-3 py-1.5 text-xs font-bold hover:bg-slate-50" type="button" @click="formatQuestion('**')"><strong>B</strong> Bold</button><button class="rounded-lg border px-3 py-1.5 text-xs italic hover:bg-slate-50" type="button" @click="formatQuestion('*')">Italic</button><button class="rounded-lg border px-3 py-1.5 font-mono text-xs hover:bg-slate-50" type="button" @click="formatQuestion('`')">Code</button><span class="self-center text-xs text-slate-500">Formatting uses Markdown. Raw HTML is not allowed.</span></div>
                    <textarea class="form-input mt-2 min-h-36 resize-y" id="question-input" x-ref="question" x-model="question" @input="if (!slugManuallyEdited) seoSlug = slugify($event.target.value)" name="question" placeholder="Enter the question. Use the formatting buttons or Markdown for emphasis, code, and lists." required maxlength="5000">{{ old('question', $mcq->question) }}</textarea>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div class="flex items-start gap-3"><span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 font-black text-brand-700">2</span><div><h2 class="text-lg font-bold text-ink-900">Answer choices</h2><p class="mt-1 text-sm text-slate-500">Enter four options and select exactly one correct answer.</p></div></div>
                    <fieldset class="mt-5 grid gap-3 sm:grid-cols-2"><legend class="sr-only">Four answer options. Select the correct answer.</legend>
                        @foreach(['A', 'B', 'C', 'D'] as $index => $label)
                            @php($saved = $savedOptions->get($label))
                            <div class="rounded-xl border border-slate-200 p-3.5 focus-within:border-brand-400 focus-within:ring-2 focus-within:ring-brand-100"><label class="flex items-center justify-between gap-3 text-sm font-bold text-slate-700" for="option-{{ strtolower($label) }}"><span>Option {{ $label }}</span><span class="flex items-center gap-2 text-xs font-medium text-slate-500"><input class="size-4 accent-brand-600" type="radio" name="correct_index" value="{{ $index }}" x-model="correctIndex" @checked((string) $selectedCorrectIndex === (string) $index) required> Correct</span></label><textarea class="mt-2 min-h-20 w-full resize-y rounded-lg border-slate-200 text-sm focus:border-brand-500 focus:ring-brand-100" id="option-{{ strtolower($label) }}" x-model="optionValues[{{ $index }}]" name="options[{{ $index }}][text]" placeholder="Enter option {{ $label }}" required maxlength="1000">{{ old('options.'.$index.'.text', $saved?->text) }}</textarea></div>
                        @endforeach
                    </fieldset>
                    @error('correct_index')<p class="form-error mt-2">{{ $message }}</p>@enderror
                    @error('options')<p class="form-error mt-2">{{ $message }}</p>@enderror
                    <label class="mt-5 block text-sm font-semibold text-slate-700">Answer explanation <span class="font-normal text-slate-500">(optional)</span><textarea class="form-input mt-1.5 min-h-24 resize-y" name="explanation" placeholder="Explain why the correct option is right.">{{ old('explanation', $mcq->explanation) }}</textarea></label>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div class="flex items-start gap-3"><span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 font-black text-brand-700">4</span><div><h2 class="text-lg font-bold text-ink-900">Search engine preview</h2><p class="mt-1 text-sm text-slate-500">A slug and metadata are generated automatically. Edit any field when needed.</p></div></div>
                    <label class="mt-5 block text-sm font-semibold text-slate-700">Question URL slug<input class="form-input mt-1.5" name="slug" x-model="seoSlug" @input="slugManuallyEdited = true" @blur="seoSlug = slugify(seoSlug)" placeholder="what-is-database-normalization" maxlength="200"><span class="mt-1 block break-all text-xs font-normal text-slate-500">{{ url('/mcqs') }}/<span x-text="seoSlug || slugify(question) || 'your-question-slug'"></span></span>@error('slug')<span class="form-error">{{ $message }}</span>@enderror</label>
                    <label class="mt-4 block text-sm font-semibold text-slate-700">SEO title<input class="form-input mt-1.5" name="meta_title" x-model="seoTitle" placeholder="Generated from the question" maxlength="255"><span class="mt-1 block text-xs font-normal text-slate-500">Preview: <span x-text="seoTitle || generatedTitle()"></span></span>@error('meta_title')<span class="form-error">{{ $message }}</span>@enderror</label>
                    <label class="mt-4 block text-sm font-semibold text-slate-700">Meta description<textarea class="form-input mt-1.5 min-h-20 resize-y" name="meta_description" x-model="seoDescription" placeholder="Generated using the question and subject." maxlength="320"></textarea><span class="mt-1 block text-xs font-normal text-slate-500">Preview: <span x-text="seoDescription || ('Practice this ' + (subjectName || 'competitive exam') + ' MCQ: ' + plainQuestion()).slice(0, 155)"></span></span>@error('meta_description')<span class="form-error">{{ $message }}</span>@enderror</label>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div class="flex items-start gap-3"><span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 font-black text-brand-700">3</span><div><h2 class="text-lg font-bold text-ink-900">Classification and publishing</h2><p class="mt-1 text-sm text-slate-500">Add the difficulty and exam tags used for filtering.</p></div></div>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2"><label class="block text-sm font-semibold text-slate-700">Difficulty<select class="form-input mt-1.5" name="difficulty" required>@foreach(['easy','medium','hard'] as $level)<option value="{{ $level }}" @selected(old('difficulty', $mcq->difficulty ?? 'medium')===$level)>{{ ucfirst($level) }}</option>@endforeach</select></label><label class="block text-sm font-semibold text-slate-700">Examinations <span class="font-normal text-slate-500">(optional, select multiple with Ctrl / Command)</span><select class="form-input mt-1.5 min-h-32" name="examination_ids[]" multiple>@foreach($exams as $exam)<option value="{{ $exam->id }}" @selected(in_array($exam->id, old('examination_ids', $mcq->examinations->modelKeys())))>{{ $exam->name }}</option>@endforeach</select></label></div>
                    <label class="mt-5 flex items-center gap-3 rounded-xl bg-slate-50 p-4 text-sm font-semibold text-slate-700"><input class="size-4 accent-brand-600" type="checkbox" name="published" value="1" @checked(old('published', $mcq->published))><span>Publish this question immediately</span></label>
                </section>

                <div class="flex flex-wrap gap-3"><button class="button-primary" type="submit" name="save_action" value="save">{{ $mcq->exists ? 'Save changes' : 'Save MCQ' }}</button>@unless($mcq->exists)<button class="button-secondary" type="submit" name="save_action" value="another">Save &amp; Add Another</button>@endunless<a class="button-secondary" href="{{ route('admin.mcqs.index') }}">Cancel</a></div>
            </form>

            <aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:sticky lg:top-24">
                <span class="text-xs font-bold uppercase tracking-widest text-brand-700">Live preview</span><h2 class="mt-2 text-xl font-black text-ink-900">Question card</h2><p class="mt-1 text-xs text-slate-500">Preview updates as you type.</p>
                <div class="mt-4 rounded-xl border border-slate-200 p-4"><p class="whitespace-pre-wrap text-sm font-semibold leading-6 text-ink-900" x-text="question || 'Your question will appear here.'"></p><div class="mt-3 space-y-2"><template x-for="(option, index) in optionValues" :key="index"><div class="rounded-lg border px-3 py-2 text-sm" :class="String(correctIndex) === String(index) ? 'border-green-300 bg-green-50 text-green-900' : 'border-slate-200 bg-slate-50 text-slate-700'"><strong x-text="String.fromCharCode(65 + index) + '.'"></strong> <span x-text="option || 'Option text'"></span></div></template></div><div class="mt-5 border-t border-slate-100 pt-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Search result</p><p class="mt-2 text-sm font-bold text-blue-800" x-text="seoTitle || generatedTitle()"></p><p class="mt-1 break-all text-xs text-green-800">{{ url('/mcqs') }}/<span x-text="seoSlug || slugify(question) || 'your-question-slug'"></span></p><p class="mt-1 text-xs leading-5 text-slate-600" x-text="seoDescription || ('Practice this ' + (subjectName || 'competitive exam') + ' MCQ: ' + plainQuestion()).slice(0, 155)"></p></div></div>
            </aside>
        </div>
    </div>
</main>
<script>
const fieldSelect = document.getElementById('field-select');
const subjectSelect = document.getElementById('subject-select');
const topicSelect = document.getElementById('topic-select');
function filterTaxonomy(resetSubject = false, resetTopic = false) {
    for (const option of subjectSelect.options) {
        if (!option.value) continue;
        const visible = !fieldSelect.value || option.dataset.field === fieldSelect.value;
        option.hidden = !visible;
        option.disabled = !visible;
        if (!visible && option.selected) subjectSelect.value = '';
    }
    if (resetSubject) subjectSelect.value = '';
    for (const option of topicSelect.options) {
        if (!option.value) continue;
        const visible = subjectSelect.value && option.dataset.subject === subjectSelect.value;
        option.hidden = !visible;
        option.disabled = !visible;
        if (!visible && option.selected) topicSelect.value = '';
    }
    if (resetTopic) topicSelect.value = '';
}
fieldSelect.addEventListener('change', () => filterTaxonomy(true, true));
subjectSelect.addEventListener('change', () => filterTaxonomy(false, true));
filterTaxonomy();
</script>
@endsection
