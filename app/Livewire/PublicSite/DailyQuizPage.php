<?php

namespace App\Livewire\PublicSite;

use App\Models\DailyQuiz;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Daily Quiz | PAKMCQSBANK')]
class DailyQuizPage extends Component
{
    public function render(): View
    {
        return view('livewire.public.daily-quiz-page', [
            'dailyQuiz' => DailyQuiz::query()
                ->whereDate('quiz_date', today())
                ->with('practiceTest.examination')
                ->first(),
        ]);
    }
}
