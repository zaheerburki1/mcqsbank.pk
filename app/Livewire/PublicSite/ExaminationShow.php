<?php

namespace App\Livewire\PublicSite;

use App\Models\Examination;
use App\Models\Mcq;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ExaminationShow extends Component
{
    use WithPagination;

    public Examination $examination;

    public function mount(Examination $examination): void
    {
        $this->examination = $examination;
    }

    public function render(): View
    {
        return view('livewire.public.examination-show', [
            'mcqs' => Mcq::query()
                ->published()
                ->whereHas('examinations', fn ($query) => $query->whereKey($this->examination->id))
                ->with(['subject:id,name,slug', 'topic:id,subject_id,name,slug', 'options:id,mcq_id,label,text,position'])
                ->latest()
                ->paginate(12),
        ]);
    }
}
