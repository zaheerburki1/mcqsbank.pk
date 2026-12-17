<?php

namespace App\Livewire\PublicSite;

use App\Models\Examination;
use App\Models\Mcq;
use App\Models\McqOption;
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

    public function mount(): void
    {
        session()->forget('mcq_practice_selections');
    }

    #[Url]
    public string $q = '';

    #[Url]
    public string $subject = '';

    #[Url]
    public string $exam = '';

    #[Url]
    public string $difficulty = '';

    /** @var array<int, bool> */
    public array $answerVisibility = [];

    /** @var array<int, bool> */
    public array $explanationVisibility = [];

    public function selectPracticeAnswer(int $mcqId, int $optionId): void
    {
        $mcq = Mcq::query()->published()->findOrFail($mcqId);
        $option = McqOption::query()->where('mcq_id', $mcq->id)->findOrFail($optionId);
        $selections = session()->get('mcq_practice_selections', []);

        $selectedOptionId = $selections[$mcqId] ?? null;
        if ($selectedOptionId !== null) {
            $selectedOption = McqOption::query()->where('mcq_id', $mcq->id)->findOrFail($selectedOptionId);
            if ($selectedOption->is_correct) {
                return;
            }
        }

        $selections[$mcqId] = $option->id;
        session()->put('mcq_practice_selections', $selections);
    }

    public function toggleAnswer(int $mcqId): void
    {
        Mcq::query()->published()->findOrFail($mcqId);

        if ($this->answerVisibility[$mcqId] ?? false) {
            unset($this->answerVisibility[$mcqId]);

            return;
        }

        $this->answerVisibility[$mcqId] = true;
    }

    public function toggleExplanation(int $mcqId): void
    {
        Mcq::query()->published()->findOrFail($mcqId);

        if ($this->explanationVisibility[$mcqId] ?? false) {
            unset($this->explanationVisibility[$mcqId]);

            return;
        }

        $this->explanationVisibility[$mcqId] = true;
    }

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

        $mcqs = $query->latest()->paginate(12)->withQueryString();
        $pageQuestionIds = $mcqs->getCollection()->modelKeys();
        $practiceSelections = array_intersect_key(session()->get('mcq_practice_selections', []), array_flip($pageQuestionIds));
        $practiceCorrectOptionIds = McqOption::query()
            ->whereIn('mcq_id', array_keys($practiceSelections))
            ->where('is_correct', true)
            ->pluck('id', 'mcq_id');
        $visibleAnswerIds = array_keys(array_filter($this->answerVisibility));
        $visibleExplanationIds = array_keys(array_filter($this->explanationVisibility));

        return view('livewire.public.mcq-catalog', [
            'mcqs' => $mcqs,
            'subjects' => Subject::query()->orderBy('name')->get(['id', 'name']),
            'examinations' => Examination::query()->orderBy('name')->get(['id', 'name']),
            'favoriteIds' => $favoriteIds,
            'correctOptions' => McqOption::query()->whereIn('mcq_id', $visibleAnswerIds)->where('is_correct', true)->get(['mcq_id', 'label', 'text'])->keyBy('mcq_id'),
            'explanations' => Mcq::query()->published()->whereIn('id', $visibleExplanationIds)->pluck('explanation', 'id'),
            'practiceCorrectOptionIds' => $practiceCorrectOptionIds,
            'practiceSelections' => $practiceSelections,
        ]);
    }
}
