<?php

namespace App\Actions\Tests;

use App\Models\AttemptQuestion;
use App\Models\AttemptQuestionOption;
use App\Models\Mcq;
use App\Models\PracticeTest;
use App\Models\TestAttempt;
use App\Models\TestQuestion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartTestAttempt
{
    public function handle(User $user, PracticeTest $test, bool $startFresh = false): TestAttempt
    {
        abort_unless($test->published && ($test->published_at === null || $test->published_at->isPast()), 404);

        return DB::transaction(function () use ($user, $test, $startFresh): TestAttempt {
            $existingAttempt = TestAttempt::query()
                ->where('user_id', $user->id)
                ->where('practice_test_id', $test->id)
                ->where('status', 'in_progress')
                ->latest('id')
                ->first();

            if ($existingAttempt !== null && ($existingAttempt->expires_at === null || $existingAttempt->expires_at->isFuture())) {
                return $existingAttempt;
            }

            if ($existingAttempt !== null) {
                $completedAttempt = app(SubmitTestAttempt::class)->handle($existingAttempt, $user, true);

                if (! $startFresh) {
                    return $completedAttempt;
                }
            }

            $questions = $test->selection_mode === 'fixed'
                ? $this->fixedQuestions($test)
                : $this->randomQuestions($test);

            if ($questions->isEmpty()) {
                throw ValidationException::withMessages([
                    'test' => 'This test does not have enough published questions yet.',
                ]);
            }

            if ($test->shuffle_questions) {
                $questions = $questions->shuffle()->values();
            }

            $attempt = TestAttempt::create([
                'practice_test_id' => $test->id,
                'user_id' => $user->id,
                'status' => 'in_progress',
                'started_at' => now(),
                'expires_at' => $test->duration_seconds === null ? null : now()->addSeconds($test->duration_seconds),
                'maximum_score' => 0,
            ]);

            $maximumScore = 0;

            foreach ($questions as $index => $questionEntry) {
                /** @var Mcq $mcq */
                $mcq = $questionEntry instanceof Mcq ? $questionEntry : $questionEntry->mcq;
                $marks = $questionEntry instanceof Mcq || $questionEntry->marks === null
                    ? (float) $test->positive_marks
                    : (float) $questionEntry->marks;

                $attemptQuestion = AttemptQuestion::create([
                    'test_attempt_id' => $attempt->id,
                    'mcq_id' => $mcq->id,
                    'position' => $index + 1,
                    'question_snapshot' => $mcq->question,
                    'marks_available' => $marks,
                ]);

                $options = $mcq->options;

                if ($test->shuffle_options) {
                    $options = $options->shuffle()->values();
                }

                foreach ($options as $optionIndex => $option) {
                    AttemptQuestionOption::create([
                        'attempt_question_id' => $attemptQuestion->id,
                        'mcq_option_id' => $option->id,
                        'label' => chr(65 + $optionIndex),
                        'text_snapshot' => $option->text,
                        'position' => $optionIndex + 1,
                        'is_correct_snapshot' => $option->is_correct,
                    ]);
                }

                $maximumScore += $marks;
            }

            $attempt->update(['maximum_score' => $maximumScore]);

            return $attempt;
        });
    }

    /** @return Collection<int, TestQuestion> */
    private function fixedQuestions(PracticeTest $test): Collection
    {
        return $test->questions()
            ->with(['mcq.options' => fn ($query) => $query->orderBy('position')])
            ->get()
            ->filter(fn ($question): bool => $question->mcq !== null && $question->mcq->published)
            ->values();
    }

    /** @return Collection<int, Mcq> */
    private function randomQuestions(PracticeTest $test): Collection
    {
        $query = Mcq::query()->published()->with(['options' => fn ($query) => $query->orderBy('position')]);

        if ($test->subjects()->exists()) {
            $query->whereIn('subject_id', $test->subjects()->select('subjects.id'));
        }

        if ($test->topics()->exists()) {
            $query->whereIn('topic_id', $test->topics()->select('topics.id'));
        }

        if ($test->examination_id !== null) {
            $query->whereHas('examinations', fn ($examinations) => $examinations->whereKey($test->examination_id));
        }

        return $query->inRandomOrder()->limit($test->question_count)->get();
    }
}
