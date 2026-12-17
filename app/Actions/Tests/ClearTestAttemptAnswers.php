<?php

namespace App\Actions\Tests;

use App\Models\AttemptAnswer;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClearTestAttemptAnswers
{
    public function handle(TestAttempt $attempt, User $user): void
    {
        abort_unless($attempt->user_id === $user->id, 403);

        DB::transaction(function () use ($attempt, $user): void {
            $lockedAttempt = TestAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_unless($lockedAttempt->user_id === $user->id, 403);

            if ($lockedAttempt->status !== 'in_progress') {
                return;
            }

            $questionIds = $lockedAttempt->questions()->pluck('id');
            AttemptAnswer::query()->whereIn('attempt_question_id', $questionIds)->delete();
        });
    }
}
