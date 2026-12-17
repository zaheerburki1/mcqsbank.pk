<?php

namespace App\Livewire\PublicSite;

use App\Models\DailyQuiz;
use App\Models\Examination;
use App\Models\Mcq;
use App\Models\PracticeTest;
use App\Models\Subject;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pakistan Competitive Exam Preparation | PAKMCQSBANK')]
class HomePage extends Component
{
    public string $search = '';

    public function searchQuestions(): mixed
    {
        return $this->redirectRoute('mcqs.index', ['q' => trim($this->search)]);
    }

    public function render(): View
    {
        $latestMcqs = Mcq::query()
            ->published()
            ->with(['subject:id,name,slug', 'topic:id,subject_id,name,slug', 'options:id,mcq_id,label,text,position,is_correct', 'examinations:id,name,slug', 'tags:id,name,slug'])
            ->latest()
            ->limit(4)
            ->get();

        $favoriteIds = auth()->check()
            ? auth()->user()->favoriteMcqs()->whereKey($latestMcqs->modelKeys())->pluck('mcqs.id')->all()
            : [];

        return view('livewire.public.home-page', [
            'subjects' => Subject::query()
                ->withCount(['mcqs' => fn ($query) => $query->published()])
                ->orderByDesc('mcqs_count')
                ->limit(8)
                ->get(),
            'examinations' => Examination::query()
                ->withCount(['mcqs' => fn ($query) => $query->published()])
                ->orderBy('name')
                ->get(),
            'latestMcqs' => $latestMcqs,
            'favoriteIds' => $favoriteIds,
            'popularTests' => PracticeTest::query()
                ->published()
                ->with('examination')
                ->withCount('attempts')
                ->orderByDesc('attempts_count')
                ->limit(3)
                ->get(),
            'dailyQuiz' => DailyQuiz::query()
                ->whereDate('quiz_date', today())
                ->with('practiceTest')
                ->first(),
            'questionCount' => Mcq::query()->published()->count(),
        ]);
    }
}
