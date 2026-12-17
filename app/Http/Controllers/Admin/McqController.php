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

    public function create(): View
    {
        return $this->form(new Mcq);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request): void {
            $mcq = Mcq::create(collect($data)->except(['options', 'examination_ids'])->all() + ['created_by' => $request->user()->id]);
            $this->saveOptions($mcq, $data['options']);
            $mcq->examinations()->sync($data['examination_ids'] ?? []);
        });

        return redirect()->route('admin.mcqs.index')->with('status', 'MCQ added.');
    }

    public function edit(Mcq $mcq): View
    {
        return $this->form($mcq->load(['options', 'examinations']));
    }

    public function update(Request $request, Mcq $mcq): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $mcq): void {
            $mcq->update(collect($data)->except(['options', 'examination_ids'])->all());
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

    private function form(Mcq $mcq): View
    {
        return view('admin.mcqs.form', [
            'mcq' => $mcq,
            'fields' => Field::orderBy('name')->get(),
            'subjects' => Subject::with('field')->orderBy('name')->get(),
            'units' => Topic::with('subject')->orderBy('name')->get(),
            'exams' => Examination::orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:10000'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'topic_id' => ['nullable', 'exists:topics,id'],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'published' => ['nullable', 'boolean'],
            'options' => ['required', 'array', 'size:4'],
            'options.*.text' => ['required', 'string', 'max:1000'],
            'correct_index' => ['required', Rule::in(['0', '1', '2', '3'])],
            'examination_ids' => ['nullable', 'array'],
            'examination_ids.*' => ['integer', 'exists:examinations,id'],
        ]);

        if (! empty($data['topic_id']) && ! Topic::whereKey($data['topic_id'])->where('subject_id', $data['subject_id'])->exists()) {
            throw ValidationException::withMessages(['topic_id' => 'Choose a unit/chapter from the selected subject.']);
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
