<?php

namespace App\Livewire\PublicSite;

use App\Models\PracticeTest;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TestShow extends Component
{
    public PracticeTest $practiceTest;

    public function mount(PracticeTest $practiceTest): void
    {
        abort_unless($practiceTest->published && ($practiceTest->published_at === null || $practiceTest->published_at->isPast()), 404);

        $this->practiceTest = $practiceTest->load(['examination', 'subjects', 'topics']);
    }

    public function render(): View
    {
        return view('livewire.public.test-show');
    }
}
