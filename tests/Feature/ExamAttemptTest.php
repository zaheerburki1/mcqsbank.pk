<?php

namespace Tests\Feature;

use App\Actions\Tests\SaveTestAnswer;
use App\Actions\Tests\StartTestAttempt;
use App\Actions\Tests\SubmitTestAttempt;
use App\Livewire\PublicSite\McqCatalog;
use App\Livewire\PublicSite\McqPracticeCard;
use App\Livewire\PublicSite\TestAttemptPage;
use App\Livewire\PublicSite\TopicShow;
use App\Models\Mcq;
use App\Models\PracticeTest;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ExamAttemptTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_start_answer_and_submit_and_score_is_calculated_from_snapshots(): void
    {
        $student = User::factory()->create();
        $test = PracticeTest::factory()->create(['negative_marks' => 0.25]);
        $mcq = Mcq::factory()->create();
        $test->questions()->create(['mcq_id' => $mcq->id, 'position' => 1, 'marks' => 2]);

        $attempt = app(StartTestAttempt::class)->handle($student, $test);
        $question = $attempt->questions()->firstOrFail();
        $correctOption = $question->options()->where('is_correct_snapshot', true)->firstOrFail();
        app(SaveTestAnswer::class)->handle($student, $attempt, $question->id, $correctOption->id);

        $result = app(SubmitTestAttempt::class)->handle($attempt, $student);

        $this->assertSame('submitted', $result->status);
        $this->assertSame('2.00', $result->score);
        $this->assertSame(1, $result->correct_count);
        $this->assertSame(0, $result->incorrect_count);
    }

    public function test_student_cannot_answer_another_students_attempt(): void
    {
        $owner = User::factory()->create();
        $otherStudent = User::factory()->create();
        $test = PracticeTest::factory()->create();
        $mcq = Mcq::factory()->create();
        $test->questions()->create(['mcq_id' => $mcq->id, 'position' => 1, 'marks' => 1]);
        $attempt = app(StartTestAttempt::class)->handle($owner, $test);
        $question = $attempt->questions()->firstOrFail();
        $option = $question->options()->firstOrFail();

        $this->expectException(HttpException::class);
        app(SaveTestAnswer::class)->handle($otherStudent, $attempt, $question->id, $option->id);
    }

    public function test_public_mcq_page_does_not_render_the_correct_answer(): void
    {
        $mcq = Mcq::factory()->create();

        $response = $this->get(route('mcqs.index'));

        $response->assertOk()->assertSee($mcq->question)->assertDontSee('is_correct_snapshot')->assertDontSee('correct_option');
    }

    public function test_home_and_unit_mcq_cards_share_retryable_answer_feedback(): void
    {
        $mcq = Mcq::factory()->create();
        $topic = Topic::factory()->create(['subject_id' => $mcq->subject_id, 'name' => 'Normalization']);
        $mcq->update(['topic_id' => $topic->id]);
        $wrongOptions = $mcq->options()->where('is_correct', false)->get();
        $correctOption = $mcq->correctOption()->firstOrFail();

        $this->get(route('home'))->assertOk()->assertSee('Unit: Normalization');
        Livewire::test(TopicShow::class, ['subject' => $mcq->subject, 'topic' => $topic])
            ->assertSee('Unit: Normalization')
            ->assertSee($mcq->question);

        Livewire::test(McqPracticeCard::class, ['mcq' => $mcq])
            ->call('selectAnswer', $wrongOptions[0]->id)
            ->assertSee('Incorrect Answer! Try Again.')
            ->assertSeeHtml('bg-red-100')
            ->assertSeeHtml('aria-label="Incorrect answer"')
            ->assertDontSeeHtml('bg-green-100')
            ->call('selectAnswer', $wrongOptions[1]->id)
            ->assertSee('Incorrect Answer! Try Again.')
            ->call('selectAnswer', $correctOption->id)
            ->assertSee('Correct Answer!')
            ->assertSeeHtml('bg-green-100')
            ->assertSeeHtml('aria-label="Correct answer"')
            ->assertDontSeeHtml('aria-label="Incorrect answer"')
            ->assertSeeHtml('disabled');
    }

    public function test_answer_and_explanation_buttons_toggle_content_independently(): void
    {
        $mcq = Mcq::factory()->create(['explanation' => 'A saved explanation for this item.']);

        Livewire::test(McqCatalog::class)
            ->assertSee('View Answer')
            ->assertSee('Explanation')
            ->assertDontSee('Correct answer:')
            ->assertDontSee('A saved explanation for this item.')
            ->call('toggleAnswer', $mcq->id)
            ->assertSee('Correct answer:')
            ->call('toggleAnswer', $mcq->id)
            ->assertDontSee('Correct answer:')
            ->call('toggleExplanation', $mcq->id)
            ->assertSee('A saved explanation for this item.')
            ->call('toggleExplanation', $mcq->id)
            ->assertDontSee('A saved explanation for this item.');
    }

    public function test_practice_mode_allows_unlimited_wrong_retries_and_locks_after_correct_answer(): void
    {
        $mcq = Mcq::factory()->create();
        $wrongOptions = $mcq->options()->where('is_correct', false)->get();
        $correctOption = $mcq->correctOption()->firstOrFail();
        $component = Livewire::test(McqCatalog::class);

        foreach ($wrongOptions as $wrongOption) {
            $component->call('selectPracticeAnswer', $mcq->id, $wrongOption->id)
                ->assertSee('Incorrect Answer!')
                ->assertSee('Try Again.')
                ->assertSeeHtml('bg-red-100')
                ->assertSeeHtml('aria-label="Incorrect answer"')
                ->assertDontSeeHtml('bg-green-100')
                ->assertDontSeeHtml('disabled');

            $this->assertSelectedOptionHasRedBackground($component->html());
        }

        $component->call('selectPracticeAnswer', $mcq->id, $correctOption->id)
            ->assertSee('Correct Answer!')
            ->assertSeeHtml('bg-green-100')
            ->assertSeeHtml('aria-label="Correct answer"')
            ->assertDontSeeHtml('aria-label="Incorrect answer"')
            ->assertSeeHtml('disabled');

        $component->call('selectPracticeAnswer', $mcq->id, $wrongOptions->first()->id)
            ->assertSee('Correct Answer!');
    }

    public function test_refreshing_practice_mode_clears_previous_answer_feedback(): void
    {
        $mcq = Mcq::factory()->create();
        $wrongOption = $mcq->options()->where('is_correct', false)->firstOrFail();

        Livewire::test(McqCatalog::class)
            ->call('selectPracticeAnswer', $mcq->id, $wrongOption->id)
            ->assertSee('Incorrect Answer!');

        $this->get(route('mcqs.index'))
            ->assertOk()
            ->assertDontSee('Incorrect Answer!')
            ->assertDontSee('aria-pressed="true"');
    }

    public function test_test_mode_allows_wrong_retries_and_locks_after_correct_answer(): void
    {
        $student = User::factory()->create();
        $test = PracticeTest::factory()->create();
        $mcq = Mcq::factory()->create();
        $topic = Topic::factory()->create(['subject_id' => $mcq->subject_id, 'name' => 'Normalization']);
        $mcq->update(['topic_id' => $topic->id]);
        $test->questions()->create(['mcq_id' => $mcq->id, 'position' => 1, 'marks' => 1]);
        $attempt = app(StartTestAttempt::class)->handle($student, $test);
        $question = $attempt->questions()->firstOrFail();
        $wrongOptions = $question->options()->where('is_correct_snapshot', false)->get();
        $correctOption = $question->options()->where('is_correct_snapshot', true)->firstOrFail();

        $component = Livewire::actingAs($student)->test(TestAttemptPage::class, ['practiceTest' => $test])
            ->assertSee('Unit: Normalization');

        foreach ($wrongOptions as $wrongOption) {
            $component->call('choose', $question->id, $wrongOption->id)
                ->assertSee('Incorrect Answer!')
                ->assertSee('Try Again.')
                ->assertSeeHtml('bg-red-100')
                ->assertSeeHtml('aria-label="Incorrect answer"')
                ->assertDontSeeHtml('bg-green-100')
                ->assertDontSeeHtml('disabled');

            $this->assertSelectedOptionHasRedBackground($component->html());
        }

        $component->call('choose', $question->id, $correctOption->id)
            ->assertSee('Correct Answer!')
            ->assertSeeHtml('bg-green-100')
            ->assertSeeHtml('aria-label="Correct answer"')
            ->assertDontSeeHtml('aria-label="Incorrect answer"')
            ->assertSeeHtml('disabled');

        try {
            app(SaveTestAnswer::class)->handle($student, $attempt, $question->id, $wrongOptions->first()->id);
            $this->fail('A correctly answered test question should be locked.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('attempt', $exception->errors());
        }

        $this->assertSame($correctOption->id, $question->answer()->value('attempt_question_option_id'));
        $result = app(SubmitTestAttempt::class)->handle($attempt, $student);
        $this->assertSame('1.00', $result->score);
        $this->assertSame(1, $result->correct_count);
        $this->assertSame(0, $result->incorrect_count);
        $this->actingAs($student)->get(route('tests.result', $result))
            ->assertOk()
            ->assertSee('Unit: Normalization');
    }

    public function test_refreshing_test_mode_clears_saved_answers_for_the_active_attempt(): void
    {
        $student = User::factory()->create();
        $test = PracticeTest::factory()->create();
        $mcq = Mcq::factory()->create();
        $test->questions()->create(['mcq_id' => $mcq->id, 'position' => 1, 'marks' => 1]);
        $attempt = app(StartTestAttempt::class)->handle($student, $test);
        $question = $attempt->questions()->firstOrFail();
        $wrongOption = $question->options()->where('is_correct_snapshot', false)->firstOrFail();
        app(SaveTestAnswer::class)->handle($student, $attempt, $question->id, $wrongOption->id);

        $this->assertDatabaseHas('attempt_answers', ['attempt_question_id' => $question->id]);

        $this->actingAs($student)->get(route('tests.attempt', $test->slug))
            ->assertOk()
            ->assertDontSee('Incorrect Answer!')
            ->assertDontSee('aria-pressed="true"');

        $this->assertDatabaseMissing('attempt_answers', ['attempt_question_id' => $question->id]);
    }

    private function assertSelectedOptionHasRedBackground(string $html): void
    {
        $document = new \DOMDocument;
        $document->loadHTML($html);
        $selectedButton = (new \DOMXPath($document))->query('//button[@aria-pressed="true"]')->item(0);

        $this->assertNotNull($selectedButton);
        $this->assertStringContainsString('bg-red-100', $selectedButton->getAttribute('class'));
        $this->assertStringNotContainsString('bg-slate-50', $selectedButton->getAttribute('class'));
    }
}
