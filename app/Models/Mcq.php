<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mcq extends Model
{
    use HasFactory;

    protected $fillable = ['question', 'explanation', 'subject_id', 'topic_id', 'difficulty', 'created_by', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function options(): HasMany
    {
        return $this->hasMany(McqOption::class)->orderBy('position');
    }

    public function correctOption(): HasMany
    {
        return $this->hasMany(McqOption::class)->where('is_correct', true);
    }

    public function examinations(): BelongsToMany
    {
        return $this->belongsToMany(Examination::class)->withPivot(['exam_year'])->withTimestamps();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function testQuestions(): HasMany
    {
        return $this->hasMany(TestQuestion::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mcq_favorites')->withTimestamps();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $query) use ($term): void {
            $query->where('question', 'like', '%'.$term.'%')
                ->orWhereHas('options', fn (Builder $options): Builder => $options->where('text', 'like', '%'.$term.'%'));
        });
    }
}
