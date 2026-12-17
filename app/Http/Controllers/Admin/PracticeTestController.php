<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Examination;
use App\Models\Mcq;
use App\Models\PracticeTest;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PracticeTestController extends Controller
{
    public function index(): View
    {
        return view('admin.tests.index', ['tests' => PracticeTest::query()->with('examination')->withCount('attempts')->latest()->paginate(20)]);
    }

    public function create(): View
    {
        return $this->form(new PracticeTest);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request): void {
            $test = PracticeTest::create(collect($data)->except(['mcq_ids', 'subject_ids', 'topic_ids'])->all() + ['created_by' => $request->user()->id]);
            $this->syncQuestionSets($test, $data);
        });

        return redirect()->route('admin.tests.index')->with('status', 'Practice test created.');
    }

    public function edit(PracticeTest $test): View
    {
        return $this->form($test->load(['questions', 'subjects', 'topics']));
    }

    public function update(Request $request, PracticeTest $test): RedirectResponse
    {
        $data = $this->validated($request, $test);
        DB::transaction(function () use ($data, $test): void {
            $test->update(collect($data)->except(['mcq_ids', 'subject_ids', 'topic_ids'])->all());
            $this->syncQuestionSets($test, $data);
        });

        return redirect()->route('admin.tests.index')->with('status', 'Practice test updated.');
    }

    public function destroy(PracticeTest $test): RedirectResponse
    {
        abort_if($test->attempts()->exists(), 409, 'Tests with student attempts cannot be deleted. Unpublish them instead.');
        $test->delete();

        return back()->with('status', 'Practice test deleted.');
    }

    private function form(PracticeTest $test): View
    {
        return view('admin.tests.form', [
            'test' => $test,
            'examinations' => Examination::orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'topics' => Topic::with('subject')->orderBy('name')->get(),
            'mcqs' => Mcq::published()->orderByDesc('id')->limit(500)->get(['id', 'question']),
        ]);
    }

    private function validated(Request $request, ?PracticeTest $test = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190', Rule::unique('practice_tests', 'slug')->ignore($test?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', Rule::in(['practice', 'mock', 'daily'])],
            'selection_mode' => ['required', Rule::in(['fixed', 'random'])],
            'examination_id' => ['nullable', 'exists:examinations,id'],
            'question_count' => ['required', 'integer', 'min:1', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'positive_marks' => ['required', 'numeric', 'min:0', 'max:100'],
            'negative_marks' => ['required', 'numeric', 'min:0', 'max:100'],
            'pass_mark' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'published' => ['nullable', 'boolean'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['integer', 'exists:subjects,id'],
            'topic_ids' => ['nullable', 'array'],
            'topic_ids.*' => ['integer', 'exists:topics,id'],
            'mcq_ids' => ['nullable', 'array'],
            'mcq_ids.*' => ['integer', 'exists:mcqs,id'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);

        if ($data['selection_mode'] === 'fixed' && count($data['mcq_ids'] ?? []) !== $data['question_count']) {
            throw ValidationException::withMessages(['mcq_ids' => 'Select exactly the configured number of fixed questions.']);
        }
        if ($data['selection_mode'] === 'fixed' && Mcq::query()->published()->whereIn('id', $data['mcq_ids'])->count() !== count($data['mcq_ids'])) {
            throw ValidationException::withMessages(['mcq_ids' => 'Only published MCQs can be added to a practice test.']);
        }

        $data['slug'] = Str::slug($data['slug'] ?: $data['title']);
        $data['duration_seconds'] = isset($data['duration_minutes']) ? $data['duration_minutes'] * 60 : null;
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['shuffle_options'] = $request->boolean('shuffle_options');
        $data['published'] = $request->boolean('published');
        $data['published_at'] = $data['published'] ? ($test?->published_at ?? now()) : null;
        unset($data['duration_minutes']);

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function syncQuestionSets(PracticeTest $test, array $data): void
    {
        $test->subjects()->sync($data['subject_ids'] ?? []);
        $test->topics()->sync($data['topic_ids'] ?? []);
        $test->questions()->delete();
        if ($data['selection_mode'] === 'fixed') {
            foreach ($data['mcq_ids'] as $index => $mcqId) {
                $test->questions()->create(['mcq_id' => $mcqId, 'position' => $index + 1, 'marks' => $data['positive_marks']]);
            }
        }
    }
}
