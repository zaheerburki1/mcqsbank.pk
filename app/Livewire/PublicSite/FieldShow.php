<?php

namespace App\Livewire\PublicSite;

use App\Models\Field;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class FieldShow extends Component
{
    use WithPagination;

    public Field $field;

    #[Url]
    public string $q = '';

    public function mount(Field $field): void
    {
        $this->field = $field;
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $subjects = $this->field->subjects()
            ->withCount(['topics', 'mcqs' => fn ($query) => $query->published()])
            ->when(trim($this->q) !== '', fn ($query) => $query->where('name', 'like', '%'.trim($this->q).'%'))
            ->orderBy('name')
            ->paginate(18);

        return view('livewire.public.field-show', ['subjects' => $subjects]);
    }
}
