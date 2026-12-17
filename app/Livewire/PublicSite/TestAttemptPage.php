<?php

namespace App\Livewire\PublicSite;

use App\Actions\Tests\ClearTestAttemptAnswers;
use App\Actions\Tests\SaveTestAnswer;
use App\Actions\Tests\StartTestAttempt;
use App\Actions\Tests\SubmitTestAttempt;
use App\Models\PracticeTest;
use App\Models\TestAttempt;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TestAttemptPage extends Component
{
    public PracticeTest $practiceTest;

    public TestAttempt $attempt;

    public function mount(PracticeTest $practiceTest): void
    {
        abort_unless(Auth::check(), 401);
        abort_unless($practiceTest->published && ($practiceTest->published_at === null || $practiceTest->published_at->isPast()), 404);

        $this->practiceTest = $practiceTest;
        $this->attempt = app(StartTestAttempt::class)->handle(Auth::user(), $practiceTest, request()->boolean('restart'));

        if ($this->attempt->status !== 'in_progress') {
            $this->redirectRoute('tests.result', $this->attempt, navigate: true);

            return;
        }

        app(ClearTestAttemptAnswers::class)->handle($this->attempt, Auth::user());
    }

    public function choose(int $questionId, int $optionId): void
    {
        app(SaveTestAnswer::class)->handle(Auth::user(), $this->attempt, $questionId, $optionId);
        $this->attempt->refresh();
    }

    public function submit(): void
    {
        $attempt = app(SubmitTestAttempt::class)->handle($this->attempt, Auth::user());
        $this->redirectRoute('tests.result', $attempt, navigate: true);
    }

    public function render(): View
    {
        $this->attempt->refresh();
        if ($this->attempt->expires_at?->isPast() && $this->attempt->status === 'in_progress') {
            $this->attempt = app(SubmitTestAttempt::class)->handle($this->attempt, Auth::user(), true);
            $this->redirectRoute('tests.result', $this->attempt, navigate: true);
        }

        return view('livewire.public.test-attempt-page', [
            'questions' => $this->attempt->questions()->with(['options', 'answer.selectedOption', 'mcq.topic:id,name'])->get(),
        ]);
    }
}
