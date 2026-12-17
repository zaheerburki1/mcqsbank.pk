<?php

namespace App\Livewire\PublicSite;

use App\Models\Subject;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Browse Subjects | PAKMCQSBANK')]
class SubjectIndex extends Component
{
    public function render(): View
    {
        return view('livewire.public.subject-index', [
            'subjects' => Subject::query()
                ->with('field:id,name')
                ->withCount(['mcqs' => fn ($query) => $query->published()])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
