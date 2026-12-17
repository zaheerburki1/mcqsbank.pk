<?php

namespace Database\Factories;

use App\Models\Mcq;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Mcq> */
class McqFactory extends Factory
{
    public function definition(): array
    {
        return [
            'question' => fake()->sentence().'?',
            'explanation' => fake()->paragraph(),
            'subject_id' => Subject::factory(),
            'topic_id' => null,
            'difficulty' => fake()->randomElement(['easy', 'medium', 'hard']),
            'created_by' => User::factory(),
            'published' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Mcq $mcq): void {
            foreach (['Option A', 'Option B', 'Option C', 'Option D'] as $index => $text) {
                $mcq->options()->create([
                    'label' => chr(65 + $index),
                    'text' => $text,
                    'position' => $index + 1,
                    'is_correct' => $index === 1,
                ]);
            }
        });
    }
}
