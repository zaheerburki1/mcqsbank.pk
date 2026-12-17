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
}
