<?php

namespace App\Actions\Tests;

use App\Models\AttemptAnswer;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SubmitTestAttempt
{
    public function handle(TestAttempt $attempt, User $user, bool $expired = false): TestAttempt
    {
        abort_unless($attempt->user_id === $user->id || $user->isAdmin(), 403);

        return DB::transaction(function () use ($attempt, $user, $expired): TestAttempt {
            $lockedAttempt = TestAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_unless($lockedAttempt->user_id === $user->id || $user->isAdmin(), 403);

            if ($lockedAttempt->status !== 'in_progress') {
                return $lockedAttempt;
            }

            $timedOut = $expired || ($lockedAttempt->expires_at !== null && $lockedAttempt->expires_at->isPast());
            $questions = $lockedAttempt->questions()->with(['answer.selectedOption'])->get();
            $score = 0.0;
            $correctCount = 0;
            $incorrectCount = 0;
            $unansweredCount = 0;
            $negativeMarks = (float) $lockedAttempt->practiceTest->negative_marks;

            foreach ($questions as $question) {
                $answer = $question->answer;
                $selectedOption = $answer?->selectedOption;

                if ($selectedOption === null) {
                    $unansweredCount++;
                    AttemptAnswer::updateOrCreate(
                        ['attempt_question_id' => $question->id],
                        ['attempt_question_option_id' => null, 'is_correct' => null, 'marks_awarded' => 0, 'answered_at' => null],
                    );

                    continue;
                }

                $isCorrect = $selectedOption->is_correct_snapshot;
                $marksAwarded = $isCorrect ? (float) $question->marks_available : -$negativeMarks;
                $answer->update(['is_correct' => $isCorrect, 'marks_awarded' => $marksAwarded]);
                $score += $marksAwarded;

                if ($isCorrect) {
                    $correctCount++;
                } else {
                    $incorrectCount++;
                }
            }

            $lockedAttempt->update([
                'status' => $timedOut ? 'expired' : 'submitted',
                'submitted_at' => now(),
                'score' => max(0, $score),
                'correct_count' => $correctCount,
                'incorrect_count' => $incorrectCount,
                'unanswered_count' => $unansweredCount,
            ]);

            return $lockedAttempt->refresh();
        });
    }
}
