<?php

namespace Database\Seeders;

use App\Models\DailyQuiz;
use App\Models\Examination;
use App\Models\Field;
use App\Models\Mcq;
use App\Models\PracticeTest;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = (string) env('ADMIN_EMAIL', 'admin@pakmcqsbank.pk');
        $adminPassword = env('ADMIN_PASSWORD');

        if (! User::query()->where('email', $adminEmail)->exists() && blank($adminPassword)) {
            throw new \RuntimeException('Set ADMIN_PASSWORD before creating the initial administrator.');
        }

        User::firstOrCreate(
            ['email' => $adminEmail],
            ['name' => 'PAKMCQSBANK Admin', 'password' => Hash::make((string) $adminPassword), 'role' => 'admin'],
        );

        $field = Field::firstOrCreate(['slug' => 'general'], ['name' => 'General']);
        $subjects = collect([
            'English', 'General Knowledge', 'Pakistan Studies', 'Islamic Studies',
            'Everyday Science', 'Mathematics', 'Computer Science',
        ])->mapWithKeys(fn (string $name): array => [
            $name => Subject::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'field_id' => $field->id],
            ),
        ]);

        $examinations = collect(['FPSC', 'CSS', 'PPSC', 'KPPSC', 'PMS', 'NTS', 'ETEA'])
            ->map(fn (string $name): Examination => Examination::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            ));

        $sampleQuestions = [
            [
                'question' => 'Which is the capital city of Pakistan?',
                'options' => ['Karachi', 'Islamabad', 'Lahore', 'Peshawar'],
                'correct' => 1,
                'subject' => 'Pakistan Studies',
                'topic' => 'Pakistan Geography',
                'exam' => 'FPSC',
                'explanation' => 'Islamabad has been Pakistan’s capital since the 1960s.',
            ],
            [
                'question' => 'Choose the correct plural of “criterion”.',
                'options' => ['criterions', 'criterias', 'criteria', 'criteriones'],
                'correct' => 2,
                'subject' => 'English',
                'topic' => 'Grammar',
                'exam' => 'CSS',
                'explanation' => '“Criteria” is the plural form of “criterion”.',
            ],
        ];

        foreach ($sampleQuestions as $sampleQuestion) {
            $topicSlug = Str::slug($sampleQuestion['topic']);
            $topic = Topic::firstOrCreate(
                ['subject_id' => $subjects[$sampleQuestion['subject']]->id, 'slug' => $topicSlug],
                ['name' => $sampleQuestion['topic']],
            );

            $mcq = Mcq::firstOrCreate(
                ['question' => $sampleQuestion['question']],
                [
                    'explanation' => $sampleQuestion['explanation'],
                    'subject_id' => $subjects[$sampleQuestion['subject']]->id,
                    'topic_id' => $topic->id,
                    'difficulty' => 'easy',
                    'published' => true,
                ],
            );

            if (! $mcq->options()->exists()) {
                foreach ($sampleQuestion['options'] as $index => $optionText) {
                    $mcq->options()->create([
                        'label' => chr(65 + $index),
                        'text' => $optionText,
                        'position' => $index + 1,
                        'is_correct' => $index === $sampleQuestion['correct'],
                    ]);
                }
            }

            $mcq->examinations()->syncWithoutDetaching([
                $examinations->first(fn (Examination $examination): bool => $examination->slug === Str::slug($sampleQuestion['exam']))->id,
            ]);
        }

        $dailyTest = PracticeTest::firstOrCreate(
            ['slug' => 'daily-general-practice'],
            [
                'title' => 'Daily General Practice',
                'description' => 'A short daily practice set from the sample question bank.',
                'type' => 'daily',
                'selection_mode' => 'random',
                'question_count' => 10,
                'duration_seconds' => 600,
                'positive_marks' => 1,
                'negative_marks' => 0.25,
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'published' => true,
                'published_at' => now(),
            ],
        );

        DailyQuiz::updateOrCreate(
            ['practice_test_id' => $dailyTest->id],
            ['quiz_date' => today()->toDateString()],
        );
    }
}
