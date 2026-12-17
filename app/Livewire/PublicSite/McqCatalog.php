<?php

namespace App\Livewire\PublicSite;

use App\Models\Examination;
use App\Models\Mcq;
use App\Models\Subject;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Search Competitive Exam MCQs | PAKMCQSBANK')]
class McqCatalog extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $subject = '';

    #[Url]
    public string $exam = '';

    #[Url]
    public string $difficulty = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'subject', 'exam', 'difficulty'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['q', 'subject', 'exam', 'difficulty']);
        $this->resetPage();
    }

    public function toggleFavorite(int $mcqId): void
    {
        abort_unless(auth()->check(), 403);

        $mcq = Mcq::query()->published()->findOrFail($mcqId);
        $user = auth()->user();

        if ($user->favoriteMcqs()->whereKey($mcq->id)->exists()) {
            $user->favoriteMcqs()->detach($mcq->id);
        } else {
            $user->favoriteMcqs()->syncWithoutDetaching([$mcq->id]);
        }
    }

    public function render(): View
    {
        $query = Mcq::query()
            ->published()
            ->with([
                'subject:id,name,slug',
                'topic:id,subject_id,name,slug',
                'options:id,mcq_id,label,text,position',
                'examinations:id,name,slug',
                'tags:id,name,slug',
            ]);

        if (trim($this->q) !== '') {
            $query->search(mb_substr(trim($this->q), 0, 100));
        }

        if ($this->subject !== '') {
            $query->where('subject_id', $this->subject);
        }

        if ($this->exam !== '') {
            $query->whereHas('examinations', fn ($examinations) => $examinations->whereKey($this->exam));
        }

        if (in_array($this->difficulty, ['easy', 'medium', 'hard'], true)) {
            $query->where('difficulty', $this->difficulty);
        }

        $favoriteIds = auth()->check()
            ? auth()->user()->favoriteMcqs()->pluck('mcqs.id')->all()
            : [];

        return view('livewire.public.mcq-catalog', [
            'mcqs' => $query->latest()->paginate(12)->withQueryString(),
            'subjects' => Subject::query()->orderBy('name')->get(['id', 'name']),
            'examinations' => Examination::query()->orderBy('name')->get(['id', 'name']),
            'favoriteIds' => $favoriteIds,
        ]);
    }
}
