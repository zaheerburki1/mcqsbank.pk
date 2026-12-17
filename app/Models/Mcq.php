<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Mcq extends Model
{
    use HasFactory;

    protected $fillable = ['question', 'slug', 'meta_title', 'meta_description', 'explanation', 'subject_id', 'topic_id', 'difficulty', 'created_by', 'published'];

    protected static function booted(): void
    {
        static::saving(function (Mcq $mcq): void {
            if (blank($mcq->slug)) {
                $mcq->slug = $mcq->uniqueSlug();
            }

            $plainQuestion = $mcq->plainQuestion();
            if (blank($mcq->meta_title)) {
                $mcq->meta_title = Str::limit($plainQuestion, 46).' | PAKMCQSBANK';
            }

            if (blank($mcq->meta_description)) {
                $subjectName = $mcq->subject?->name;
                $prefix = $subjectName ? 'Practice this '.$subjectName.' MCQ: ' : 'Practice this competitive exam MCQ: ';
                $mcq->meta_description = Str::limit($prefix.$plainQuestion, 155);
            }
        });
    }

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

    public function plainQuestion(): string
    {
        return trim(html_entity_decode(strip_tags(Str::markdown($this->question ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false])), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function uniqueSlug(): string
    {
        $base = Str::limit(Str::slug($this->plainQuestion()), 180, '');
        $base = $base !== '' ? $base : 'question';
        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->when($this->exists, fn (Builder $query) => $query->whereKeyNot($this->getKey()))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
