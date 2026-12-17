<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Examination;
use App\Models\Field;
use App\Models\Mcq;
use App\Models\McqOption;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class McqController extends Controller
{
    public function index(Request $request): View
    {
        $query = Mcq::query()->with(['subject.field', 'topic', 'examinations'])->latest();
        foreach (['subject_id', 'topic_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->integer($filter));
            }
        }
        if ($request->filled('q')) {
            $query->search($request->string('q')->trim()->toString());
        }

        return view('admin.mcqs.index', [
            'mcqs' => $query->paginate(15)->withQueryString(),
            'fields' => Field::orderBy('name')->get(),
            'subjects' => Subject::with('field')->orderBy('name')->get(),
            'units' => Topic::with('subject')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new Mcq, $request);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $taxonomy = collect($data)->only(['field_id', 'subject_id', 'topic_id'])->all();
        DB::transaction(function () use ($data, $request): void {
            $mcq = Mcq::create(collect($data)->except(['field_id', 'options', 'examination_ids'])->all() + ['created_by' => $request->user()->id]);
            $this->saveOptions($mcq, $data['options']);
            $mcq->examinations()->sync($data['examination_ids'] ?? []);
        });

        if ($request->input('save_action') === 'another') {
            return redirect()->route('admin.mcqs.create', $taxonomy)->with('status', 'MCQ saved. You can add the next one.');
        }

        return redirect()->route('admin.mcqs.index')->with('status', 'MCQ added.');
    }

    public function edit(Mcq $mcq): View
    {
        return $this->form($mcq->load(['options', 'examinations', 'subject.field']), request());
    }

    public function update(Request $request, Mcq $mcq): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $mcq): void {
            $mcq->update(collect($data)->except(['field_id', 'options', 'examination_ids'])->all());
            $mcq->options()->delete();
            $this->saveOptions($mcq, $data['options']);
            $mcq->examinations()->sync($data['examination_ids'] ?? []);
        });

        return redirect()->route('admin.mcqs.index')->with('status', 'MCQ updated.');
    }

    public function destroy(Mcq $mcq): RedirectResponse
    {
        $mcq->delete();

        return redirect()->route('admin.mcqs.index')->with('status', 'MCQ deleted.');
    }

    public function storeField(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120', 'unique:fields,name']]);
        $field = Field::create(['name' => trim($data['name']), 'slug' => Str::slug($data['name'])]);

        return redirect()->route('admin.mcqs.create', ['field_id' => $field->id])->with('status', 'Field created. Continue adding the MCQ.');
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'field_id' => ['required', 'exists:fields,id'],
            'name' => ['required', 'string', 'max:120', 'unique:subjects,name'],
        ]);
        $subject = Subject::create([
            'field_id' => $data['field_id'],
            'name' => trim($data['name']),
            'slug' => Str::slug($data['name']),
        ]);

        return redirect()->route('admin.mcqs.create', ['field_id' => $data['field_id'], 'subject_id' => $subject->id])->with('status', 'Subject created. Continue adding the MCQ.');
    }

    public function storeTopic(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'field_id' => ['required', 'exists:fields,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        $subject = Subject::query()->whereKey($data['subject_id'])->where('field_id', $data['field_id'])->firstOrFail();
        $slug = Str::slug($data['name']);
        if ($subject->topics()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['name' => 'A unit or chapter with this name already exists for the selected subject.']);
        }
        $topic = $subject->topics()->create(['name' => trim($data['name']), 'slug' => $slug]);

        return redirect()->route('admin.mcqs.create', ['field_id' => $data['field_id'], 'subject_id' => $subject->id, 'topic_id' => $topic->id])->with('status', 'Unit / Chapter created. Continue adding the MCQ.');
    }

    private function form(Mcq $mcq, Request $request): View
    {
        return view('admin.mcqs.form', [
            'mcq' => $mcq,
            'fields' => Field::orderBy('name')->get(),
            'subjects' => Subject::with('field')->orderBy('name')->get(),
            'units' => Topic::with('subject')->orderBy('name')->get(),
            'exams' => Examination::orderBy('name')->get(),
            'selectedFieldId' => old('field_id', $request->query('field_id', $mcq->subject?->field_id)),
            'selectedSubjectId' => old('subject_id', $request->query('subject_id', $mcq->subject_id)),
            'selectedTopicId' => old('topic_id', $request->query('topic_id', $mcq->topic_id)),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'field_id' => ['required', 'exists:fields,id'],
            'question' => ['required', 'string', 'max:5000'],
            'slug' => ['nullable', 'string', 'max:200', 'alpha_dash:ascii', Rule::unique('mcqs', 'slug')->ignore($request->route('mcq')?->id)],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'explanation' => ['nullable', 'string', 'max:10000'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'topic_id' => ['required', 'exists:topics,id'],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'published' => ['nullable', 'boolean'],
            'options' => ['required', 'array', 'size:4'],
            'options.*.text' => ['required', 'string', 'max:1000'],
            'correct_index' => ['required', Rule::in(['0', '1', '2', '3'])],
            'examination_ids' => ['nullable', 'array'],
            'examination_ids.*' => ['integer', 'exists:examinations,id'],
        ]);

        if (! Subject::whereKey($data['subject_id'])->where('field_id', $data['field_id'])->exists()) {
            throw ValidationException::withMessages(['subject_id' => 'Choose a subject from the selected field.']);
        }

        if (! Topic::whereKey($data['topic_id'])->where('subject_id', $data['subject_id'])->exists()) {
            throw ValidationException::withMessages(['topic_id' => 'Choose a unit/chapter from the selected subject.']);
        }

        $duplicateQuery = Mcq::query()
            ->where('subject_id', $data['subject_id'])
            ->whereRaw('LOWER(TRIM(question)) = ?', [mb_strtolower(trim($data['question']))]);
        if ($request->route('mcq')) {
            $duplicateQuery->where('id', '<>', $request->route('mcq')->id);
        }
        if ($duplicateQuery->exists()) {
            throw ValidationException::withMessages(['question' => 'A question with this exact text already exists in the selected subject.']);
        }

        foreach ($data['options'] as $index => &$option) {
            $option['is_correct'] = (string) $index === $data['correct_index'];
        }
        unset($option, $data['correct_index']);

        $data['published'] = $request->boolean('published');

        return $data;
    }

    private function saveOptions(Mcq $mcq, array $options): void
    {
        foreach (array_values($options) as $index => $option) {
            McqOption::create([
                'mcq_id' => $mcq->id,
                'label' => chr(65 + $index),
                'text' => $option['text'],
                'position' => $index + 1,
                'is_correct' => (bool) ($option['is_correct'] ?? false),
            ]);
        }
    }
}
