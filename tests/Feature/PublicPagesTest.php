<?php

namespace Tests\Feature;

use App\Models\Mcq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_and_seo_routes_render_without_sample_data(): void
    {
        foreach (['/', '/mcqs', '/subjects', '/exams', '/tests', '/daily-quiz', '/robots.txt', '/sitemap.xml'] as $path) {
            $this->get($path)->assertOk();
        }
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
}
