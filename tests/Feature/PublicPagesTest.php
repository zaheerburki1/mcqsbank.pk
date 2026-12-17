<?php

namespace Tests\Feature;

use App\Models\Examination;
use App\Models\Field;
use App\Models\Mcq;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_and_seo_routes_render_without_sample_data(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Prepare smarter.');

        foreach (['/', '/mcqs', '/subjects', '/exams', '/tests', '/daily-quiz', '/robots.txt', '/sitemap.xml'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_homepage_lists_all_fields_and_their_subjects_before_examinations(): void
    {
        $subjects = Subject::factory()->count(10)->create();

        $response = $this->get(route('home'))->assertOk()->assertSee('Learn by subject');
        foreach ($subjects as $subject) {
            $response->assertSee($subject->name);
            $response->assertSee($subject->field->name);
        }

        $content = $response->getContent();
        $this->assertLessThan(strpos($content, 'Popular examinations'), strpos($content, 'Learn by subject'));
    }

    public function test_formatted_question_markdown_renders_safely(): void
    {
        $this->view('components.mcq-question', ['question' => "**Important** question\n\n<script>alert('x')</script>"])
            ->assertSee('<strong>Important</strong>', false)
            ->assertDontSee('<script>', false);
    }

    public function test_published_question_has_unique_slug_page_metadata_schema_and_sitemap_entry(): void
    {
        $mcq = Mcq::factory()->create(['question' => 'What is database normalization?']);

        $this->get(route('mcqs.show', $mcq->slug))
            ->assertOk()
            ->assertSee('<h1 class="mt-5 text-2xl font-black leading-snug tracking-tight text-ink-900 sm:text-3xl">What is database normalization?</h1>', false)
            ->assertSee('<link rel="canonical" href="'.route('mcqs.show', $mcq->slug).'">', false)
            ->assertSee('What is database normalization? | PAKMCQSBANK')
            ->assertSee('"@type":"Quiz"', false)
            ->assertSee('"@type":"Question"', false);

        $sitemap = $this->get(route('sitemap'))->assertOk();
        $this->assertStringContainsString(route('mcqs.show', $mcq->slug), $sitemap->streamedContent());
    }

    public function test_unpublished_question_page_is_not_indexable_or_public(): void
    {
        $mcq = Mcq::factory()->create(['published' => false]);

        $this->get(route('mcqs.show', $mcq->slug))->assertNotFound();
        $sitemap = $this->get(route('sitemap'))->assertOk();
        $this->assertStringNotContainsString(route('mcqs.show', $mcq->slug), $sitemap->streamedContent());
    }

    public function test_duplicate_question_text_gets_a_unique_question_slug(): void
    {
        $first = Mcq::factory()->create(['question' => 'What is database normalization?']);
        $second = Mcq::factory()->create(['subject_id' => $first->subject_id, 'question' => $first->question]);

        $this->assertSame('what-is-database-normalization', $first->slug);
        $this->assertSame('what-is-database-normalization-2', $second->slug);
    }

    public function test_subjects_navigation_only_shows_the_current_hierarchy_level_and_links_to_mcqs(): void
    {
        $field = Field::factory()->create(['name' => 'Computer Science', 'slug' => 'computer-science']);
        $subject = Subject::factory()->create(['field_id' => $field->id, 'name' => 'Database', 'slug' => 'database']);
        $topic = Topic::factory()->create(['subject_id' => $subject->id, 'name' => 'Normalization', 'slug' => 'normalization']);
        $mcq = Mcq::factory()->create([
            'subject_id' => $subject->id,
            'topic_id' => $topic->id,
            'question' => 'What is database normalization?',
        ]);

        $this->get(route('subjects.index'))
            ->assertOk()
            ->assertSee('Computer Science')
            ->assertDontSee('Database')
            ->assertDontSee('Normalization');

        $this->get(route('fields.show', $field->slug))
            ->assertOk()
            ->assertSee('Database')
            ->assertSee('1 unit')
            ->assertDontSee('Normalization');

        $this->get(route('subjects.show', $subject->slug))
            ->assertOk()
            ->assertSee('Normalization')
            ->assertSee('1 question')
            ->assertDontSee('What is database normalization?');

        $this->get(route('mcqs.index'))
            ->assertOk()
            ->assertSee('Unit: Normalization');

        $this->get(route('home'))->assertOk()->assertSee('Unit: Normalization');
        $this->get(route('mcqs.show', $mcq->slug))->assertOk()->assertSee('Unit: Normalization');
        $examination = Examination::factory()->create();
        $examination->mcqs()->attach($mcq->id);
        $this->get(route('exams.show', $examination->slug))->assertOk()->assertSee('Unit: Normalization');
        $student = User::factory()->create();
        $student->favoriteMcqs()->attach($mcq->id);
        $this->actingAs($student)->get(route('student.favorites'))->assertOk()->assertSee('Unit: Normalization');

        $this->get(route('units.show', [$subject->slug, $topic->slug]))
            ->assertOk()
            ->assertSee('What is database normalization?')
            ->assertSee(route('mcqs.show', $mcq->slug), false)
            ->assertSee('Computer Science')
            ->assertSee('Database');

        $sitemap = $this->get(route('sitemap'))->assertOk()->streamedContent();
        $this->assertStringContainsString(route('fields.show', $field->slug), $sitemap);
        $this->assertStringContainsString(route('subjects.show', $subject->slug), $sitemap);
        $this->assertStringContainsString(route('units.show', [$subject->slug, $topic->slug]), $sitemap);
    }

    public function test_unit_route_is_scoped_to_the_selected_subject_and_search_filters_fields(): void
    {
        $field = Field::factory()->create(['name' => 'Computer Science', 'slug' => 'computer-science']);
        $subject = Subject::factory()->create(['field_id' => $field->id, 'name' => 'Database', 'slug' => 'database']);
        $otherSubject = Subject::factory()->create(['name' => 'Biology', 'slug' => 'biology']);
        $topic = Topic::factory()->create(['subject_id' => $otherSubject->id, 'name' => 'Cells', 'slug' => 'cells']);

        $this->get(route('units.show', [$subject->slug, $topic->slug]))->assertNotFound();
        $this->get(route('subjects.index', ['q' => 'Computer']))
            ->assertOk()
            ->assertSee('Computer Science')
            ->assertDontSee($otherSubject->field->name);
    }
}
