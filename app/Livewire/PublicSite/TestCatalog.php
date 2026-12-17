<?php

namespace App\Livewire\PublicSite;

use App\Models\Examination;
use App\Models\PracticeTest;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Practice Tests and Mock Examinations | PAKMCQSBANK')]
class TestCatalog extends Component
{
    use WithPagination;

    #[Url]
    public string $exam = '';

    #[Url]
    public string $type = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['exam', 'type'], true)) {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        $query = PracticeTest::query()->published()->with('examination')->withCount('attempts');

        if ($this->exam !== '') {
            $query->where('examination_id', $this->exam);
        }

        if (in_array($this->type, ['practice', 'mock', 'daily'], true)) {
            $query->where('type', $this->type);
        }

        return view('livewire.public.test-catalog', [
            'tests' => $query->orderByDesc('published_at')->paginate(12),
            'examinations' => Examination::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
