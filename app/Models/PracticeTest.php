<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PracticeTest extends Model
{
    use HasFactory;

    protected $fillable = [
        'examination_id', 'created_by', 'title', 'slug', 'description', 'type', 'selection_mode',
        'question_count', 'duration_seconds', 'positive_marks', 'negative_marks', 'pass_mark',
        'shuffle_questions', 'shuffle_options', 'published', 'published_at', 'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'published' => 'boolean',
            'published_at' => 'datetime',
            'positive_marks' => 'decimal:2',
            'negative_marks' => 'decimal:2',
            'pass_mark' => 'decimal:2',
        ];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(TestQuestion::class)->orderBy('position');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'test_subject');
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'test_topic');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true)
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }
}
