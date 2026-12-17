<?php

namespace Tests\Feature;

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
}
