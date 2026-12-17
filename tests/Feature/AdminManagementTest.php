<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Mcq;
use App\Models\QuestionImport;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_normalized_mcq_with_four_options_and_correct_answer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subject = Subject::factory()->create();
        $topic = Topic::factory()->create(['subject_id' => $subject->id]);
        $payload = [
            'question' => 'Which city is the capital of Pakistan?',
            'field_id' => $subject->field_id,
            'subject_id' => $subject->id,
            'topic_id' => $topic->id,
            'difficulty' => 'easy',
            'correct_index' => '1',
            'options' => [
                ['text' => 'Karachi'], ['text' => 'Islamabad'], ['text' => 'Lahore'], ['text' => 'Peshawar'],
            ],
            'published' => '1',
        ];

        $response = $this->actingAs($admin)->post(route('admin.mcqs.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.mcqs.index'));

        $mcq = Mcq::query()->where('question', $payload['question'])->firstOrFail();
        $this->assertCount(4, $mcq->options);
        $this->assertSame('Islamabad', $mcq->correctOption()->firstOrFail()->text);
        $this->assertTrue($mcq->published);
        $this->assertSame('which-city-is-the-capital-of-pakistan', $mcq->slug);
        $this->assertStringContainsString('PAKMCQSBANK', $mcq->meta_title);
        $this->assertStringContainsString($subject->name, $mcq->meta_description);
    }

    public function test_admin_taxonomy_view_keeps_fields_subjects_and_units_separate(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $field = Field::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.taxonomy.index'));

        $response->assertOk()->assertViewHas('type', 'fields')->assertViewHas('items')->assertSee('All Fields')->assertDontSee('Add Subject');
        $this->get(route('admin.taxonomy.index', 'subjects'))->assertOk()->assertViewHas('type', 'subjects')->assertSee('Field');
        $this->get(route('admin.taxonomy.index', 'units'))->assertOk()->assertViewHas('type', 'units')->assertSee('Subject');
        $this->assertNotNull($field->fresh());
    }

    public function test_admin_taxonomy_search_and_parent_deletion_safety(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $field = Field::factory()->create(['name' => 'Computer Science']);
        $subject = Subject::factory()->create(['field_id' => $field->id, 'name' => 'Database Systems']);

        $this->actingAs($admin)->get(route('admin.taxonomy.index', ['subjects', 'q' => 'Database']))
            ->assertOk()->assertSee('Database Systems')->assertSee('Computer Science');

        $this->delete(route('admin.taxonomy.destroy', ['fields', $field->id]))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('fields', ['id' => $field->id]);
    }

    public function test_admin_can_manage_units_with_a_subject_from_the_selected_field(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $field = Field::factory()->create();
        $subject = Subject::factory()->create(['field_id' => $field->id]);
        $otherFieldSubject = Subject::factory()->create();

        $this->actingAs($admin)->post(route('admin.taxonomy.store', 'units'), [
            'field_id' => $field->id,
            'subject_id' => $subject->id,
            'name' => 'Normalization',
        ])->assertRedirect(route('admin.taxonomy.index', 'units'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('topics', ['subject_id' => $subject->id, 'name' => 'Normalization']);

        $this->from(route('admin.taxonomy.index', 'units'))->post(route('admin.taxonomy.store', 'units'), [
            'field_id' => $field->id,
            'subject_id' => $otherFieldSubject->id,
            'name' => 'Invalid relationship',
        ])->assertRedirect(route('admin.taxonomy.index', 'units'))->assertSessionHasErrors('subject_id');
    }

    public function test_admin_mcq_list_handles_questions_without_subject_or_field(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mcq = Mcq::factory()->create(['subject_id' => null]);

        $response = $this->actingAs($admin)->get(route('admin.mcqs.index'));

        $response->assertOk()->assertSee($mcq->question)->assertSee('—');
    }

    public function test_admin_can_import_csv_questions_using_normalized_taxonomy(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subject = Subject::factory()->create(['name' => 'Pakistan Studies']);
        $topic = Topic::factory()->create(['subject_id' => $subject->id, 'name' => 'Geography']);
        $contents = implode(',', ['field', 'subject', 'unit', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation', 'difficulty', 'published'])."\n".
            implode(',', [$subject->field->name, 'Pakistan Studies', 'Geography', 'What is the capital?', 'Karachi', 'Islamabad', 'Lahore', 'Peshawar', 'B', 'Capital of Pakistan', 'easy', '1']);

        $response = $this->actingAs($admin)->post(route('admin.mcqs.import'), [
            'file' => UploadedFile::fake()->createWithContent('questions.csv', $contents),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('mcqs', ['question' => 'What is the capital?', 'subject_id' => $subject->id, 'published' => 1]);
        $this->assertDatabaseHas('question_imports', ['status' => 'completed', 'imported_rows' => 1, 'failed_rows' => 0]);
        $imported = Mcq::where('question', 'What is the capital?')->firstOrFail();
        $this->assertSame($topic->id, $imported->topic_id);
        $this->assertSame('Islamabad', $imported->correctOption()->firstOrFail()->text);
        $this->assertSame(1, QuestionImport::query()->count());
    }

    public function test_admin_can_open_test_builder_and_export_question_bank(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.tests.create'))->assertOk();
        $this->get(route('admin.mcqs.export'))->assertOk()->assertHeader('content-disposition');
    }

    public function test_admin_mcq_form_includes_field_selection_preview_and_import_template(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.mcqs.create'))
            ->assertOk()
            ->assertSee('Field')
            ->assertSee('Subject')
            ->assertSee('Unit')
            ->assertSee('Live preview')
            ->assertSee('Save & Add Another');

        $this->get(route('admin.mcqs.template'))
            ->assertOk()
            ->assertHeader('content-disposition')
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_cannot_create_an_exact_duplicate_question_in_same_subject(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subject = Subject::factory()->create();
        $topic = Topic::factory()->create(['subject_id' => $subject->id]);
        $existing = Mcq::factory()->create(['subject_id' => $subject->id, 'topic_id' => $topic->id, 'question' => 'Duplicate question?']);

        $response = $this->actingAs($admin)->from(route('admin.mcqs.create'))->post(route('admin.mcqs.store'), [
            'field_id' => $subject->field_id,
            'subject_id' => $subject->id,
            'topic_id' => $topic->id,
            'question' => '  duplicate question?  ',
            'options' => [['text' => 'A'], ['text' => 'B'], ['text' => 'C'], ['text' => 'D']],
            'correct_index' => '0',
            'difficulty' => 'medium',
        ]);

        $response->assertRedirect(route('admin.mcqs.create'))->assertSessionHasErrors('question');
        $this->assertSame(1, Mcq::where('subject_id', $subject->id)->where('question', $existing->question)->count());
    }

    public function test_admin_can_edit_mcq_seo_metadata(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mcq = Mcq::factory()->create(['question' => 'What does a database index do?']);
        $subject = $mcq->subject;
        $topic = Topic::factory()->create(['subject_id' => $subject->id]);

        $this->actingAs($admin)->put(route('admin.mcqs.update', $mcq), [
            'field_id' => $subject->field_id,
            'subject_id' => $subject->id,
            'topic_id' => $topic->id,
            'question' => 'What does a database index do?',
            'slug' => 'database-index-search-speed',
            'meta_title' => 'How database indexes speed up searches',
            'meta_description' => 'Learn how database indexes help retrieve matching records faster.',
            'difficulty' => 'medium',
            'options' => [['text' => 'A'], ['text' => 'B'], ['text' => 'C'], ['text' => 'D']],
            'correct_index' => '1',
        ])->assertRedirect(route('admin.mcqs.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mcqs', [
            'id' => $mcq->id,
            'slug' => 'database-index-search-speed',
            'meta_title' => 'How database indexes speed up searches',
            'meta_description' => 'Learn how database indexes help retrieve matching records faster.',
        ]);
    }
}
