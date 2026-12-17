<?php

namespace App\Livewire\PublicSite;

use App\Models\Mcq;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class TopicShow extends Component
{
    use WithPagination;

    public Subject $subject;

    public Topic $topic;

    #[Url]
    public string $q = '';

    public function mount(Subject $subject, Topic $topic): void
    {
        abort_unless($topic->subject_id === $subject->id, 404);
        $this->subject = $subject;
        $this->topic = $topic;
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $mcqs = Mcq::query()
            ->published()
            ->where('topic_id', $this->topic->id)
            ->with([
                'subject:id,name,slug',
                'topic:id,subject_id,name,slug',
                'options:id,mcq_id,label,text,position,is_correct',
                'examinations:id,name,slug',
                'tags:id,name,slug',
            ])
            ->when(trim($this->q) !== '', fn ($query) => $query->search(mb_substr(trim($this->q), 0, 100)))
            ->latest()
            ->paginate(12);

        $favoriteIds = auth()->check()
            ? auth()->user()->favoriteMcqs()->whereKey($mcqs->getCollection()->modelKeys())->pluck('mcqs.id')->all()
            : [];

        return view('livewire.public.topic-show', ['mcqs' => $mcqs, 'favoriteIds' => $favoriteIds]);
    }
}
