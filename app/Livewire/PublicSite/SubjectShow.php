<?php

namespace App\Livewire\PublicSite;

use App\Models\Mcq;
use App\Models\Subject;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class SubjectShow extends Component
{
    use WithPagination;

    public Subject $subject;

    public function mount(Subject $subject): void
    {
        $this->subject = $subject;
    }

    public function render(): View
    {
        return view('livewire.public.subject-show', [
            'mcqs' => Mcq::query()
                ->published()
                ->where('subject_id', $this->subject->id)
                ->with(['topic:id,subject_id,name,slug', 'options:id,mcq_id,label,text,position', 'examinations:id,name,slug'])
                ->latest()
                ->paginate(12),
        ]);
    }
}
