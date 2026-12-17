<?php

namespace App\Livewire\PublicSite;

use App\Models\Subject;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class SubjectShow extends Component
{
    use WithPagination;

    public Subject $subject;

    #[Url]
    public string $q = '';

    public function mount(Subject $subject): void
    {
        $this->subject = $subject;
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $units = $this->subject->topics()
            ->withCount(['mcqs' => fn ($query) => $query->published()])
            ->when(trim($this->q) !== '', fn ($query) => $query->where('name', 'like', '%'.trim($this->q).'%'))
            ->orderBy('name')
            ->paginate(18);

        return view('livewire.public.subject-show', [
            'units' => $units,
            'publishedQuestionsCount' => $this->subject->mcqs()->published()->count(),
        ]);
    }
}
