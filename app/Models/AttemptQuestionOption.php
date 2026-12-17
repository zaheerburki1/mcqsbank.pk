<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttemptQuestionOption extends Model
{
    protected $fillable = [
        'attempt_question_id', 'mcq_option_id', 'label', 'text_snapshot', 'position', 'is_correct_snapshot',
    ];

    protected function casts(): array
    {
        return ['is_correct_snapshot' => 'boolean'];
    }

    public function attemptQuestion(): BelongsTo
    {
        return $this->belongsTo(AttemptQuestion::class);
    }
}
