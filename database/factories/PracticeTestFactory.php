<?php

namespace Database\Factories;

use App\Models\PracticeTest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PracticeTest> */
class PracticeTestFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'created_by' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => fake()->sentence(),
            'type' => 'practice',
            'selection_mode' => 'fixed',
            'question_count' => 1,
            'duration_seconds' => 600,
            'positive_marks' => 1,
            'negative_marks' => 0.25,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'published' => true,
            'published_at' => now(),
        ];
    }
}
