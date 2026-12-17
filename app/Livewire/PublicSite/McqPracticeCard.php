<?php

namespace App\Livewire\PublicSite;

use App\Models\Mcq;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class McqPracticeCard extends Component
{
    public Mcq $mcq;

    #[Locked]
    public ?int $selectedOptionId = null;

    public bool $answerVisible = false;

    public bool $explanationVisible = false;

    public bool $isFavorite = false;

    public function mount(Mcq $mcq, bool $isFavorite = false): void
    {
        abort_unless($mcq->published, 404);
        $this->mcq = $mcq;
        $this->isFavorite = $isFavorite;
    }

    public function selectAnswer(int $optionId): void
    {
        $mcq = Mcq::query()->published()->with('options')->findOrFail($this->mcq->id);
        $selectedOption = $mcq->options->firstWhere('id', $this->selectedOptionId);

        if ($selectedOption?->is_correct) {
            return;
        }

        abort_unless($mcq->options->contains('id', $optionId), 404);
        $this->selectedOptionId = $optionId;
    }

    public function toggleAnswer(): void
    {
        Mcq::query()->published()->findOrFail($this->mcq->id);
        $this->answerVisible = ! $this->answerVisible;
    }

    public function toggleExplanation(): void
    {
        Mcq::query()->published()->findOrFail($this->mcq->id);
        $this->explanationVisible = ! $this->explanationVisible;
    }

    public function toggleFavorite(): void
    {
        abort_unless(auth()->check(), 403);

        $mcq = Mcq::query()->published()->findOrFail($this->mcq->id);
        $favorites = auth()->user()->favoriteMcqs();

        if ($favorites->whereKey($mcq->id)->exists()) {
            $favorites->detach($mcq->id);
            $this->isFavorite = false;
        } else {
            $favorites->syncWithoutDetaching([$mcq->id]);
            $this->isFavorite = true;
        }
    }

    public function render(): View
    {
        $this->mcq->loadMissing([
            'subject:id,name,slug',
            'topic:id,subject_id,name,slug',
            'options:id,mcq_id,label,text,position,is_correct',
            'examinations:id,name,slug',
            'tags:id,name,slug',
        ]);

        $selectedOption = $this->mcq->options->firstWhere('id', $this->selectedOptionId);

        return view('livewire.public.mcq-practice-card', [
            'answerIsCorrect' => (bool) $selectedOption?->is_correct,
            'correctOption' => $this->answerVisible ? $this->mcq->options->firstWhere('is_correct', true) : null,
        ]);
    }
}
