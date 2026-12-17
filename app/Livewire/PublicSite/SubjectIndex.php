<?php

namespace App\Livewire\PublicSite;

use App\Models\Field;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Browse Study Fields | PAKMCQSBANK')]
class SubjectIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $fields = Field::query()
            ->withCount('subjects')
            ->when(trim($this->q) !== '', fn ($query) => $query->where('name', 'like', '%'.trim($this->q).'%'))
            ->orderBy('name')
            ->paginate(18);

        return view('livewire.public.subject-index', ['fields' => $fields]);
    }
}
