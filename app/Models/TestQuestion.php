<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestQuestion extends Model
{
    protected $fillable = ['practice_test_id', 'mcq_id', 'position', 'marks'];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2'];
    }

    public function practiceTest(): BelongsTo
    {
        return $this->belongsTo(PracticeTest::class);
    }

    public function mcq(): BelongsTo
    {
        return $this->belongsTo(Mcq::class);
    }
}
