<?php

namespace App\Actions\Tests;

use App\Models\AttemptAnswer;
use App\Models\AttemptQuestion;
use App\Models\AttemptQuestionOption;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveTestAnswer
{
    public function handle(User $user, TestAttempt $attempt, int $questionId, int $optionId): AttemptAnswer
    {
        abort_unless($attempt->user_id === $user->id, 403);

        $answer = DB::transaction(function () use ($user, $attempt, $questionId, $optionId): ?AttemptAnswer {
            $lockedAttempt = TestAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_unless($lockedAttempt->user_id === $user->id, 403);

            if ($lockedAttempt->status !== 'in_progress') {
                throw ValidationException::withMessages(['attempt' => 'This test attempt is already closed.']);
            }

            if ($lockedAttempt->expires_at !== null && $lockedAttempt->expires_at->isPast()) {
                app(SubmitTestAttempt::class)->handle($lockedAttempt, $user, true);

                return null;
            }

            $question = AttemptQuestion::query()
                ->where('test_attempt_id', $lockedAttempt->id)
                ->findOrFail($questionId);

            $option = AttemptQuestionOption::query()
                ->where('attempt_question_id', $question->id)
                ->findOrFail($optionId);

            $existingAnswer = $question->answer;
            if ($existingAnswer?->attempt_question_option_id !== null) {
                $previousOption = AttemptQuestionOption::query()
                    ->where('attempt_question_id', $question->id)
                    ->findOrFail($existingAnswer->attempt_question_option_id);

                if ($previousOption->is_correct_snapshot) {
                    if ($existingAnswer->attempt_question_option_id === $option->id) {
                        return $existingAnswer;
                    }

                    throw ValidationException::withMessages(['attempt' => 'This question is already answered correctly.']);
                }
            }

            return AttemptAnswer::updateOrCreate(
                ['attempt_question_id' => $question->id],
                [
                    'attempt_question_option_id' => $option->id,
                    'is_correct' => null,
                    'marks_awarded' => 0,
                    'answered_at' => now(),
                ],
            );
        });

        if ($answer === null) {
            throw ValidationException::withMessages(['attempt' => 'Time is up. Your answers have been submitted.']);
        }

        return $answer;
    }
}
