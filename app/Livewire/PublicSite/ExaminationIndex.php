<?php

namespace App\Livewire\PublicSite;

use App\Models\Examination;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Browse Examinations | PAKMCQSBANK')]
class ExaminationIndex extends Component
{
    public function render(): View
    {
        return view('livewire.public.examination-index', [
            'examinations' => Examination::query()
                ->withCount(['mcqs' => fn ($query) => $query->published()])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
