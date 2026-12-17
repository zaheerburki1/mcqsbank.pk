<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyQuiz extends Model
{
    protected $fillable = ['quiz_date', 'practice_test_id'];

    protected function casts(): array
    {
        return ['quiz_date' => 'date'];
    }

    public function practiceTest(): BelongsTo
    {
        return $this->belongsTo(PracticeTest::class);
    }
}
