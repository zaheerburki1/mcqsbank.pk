<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mcqs', function (Blueprint $table) {
            $table->string('slug', 200)->nullable()->after('question');
            $table->string('meta_title')->nullable()->after('slug');
            $table->string('meta_description', 320)->nullable()->after('meta_title');
        });

        DB::table('mcqs')
            ->leftJoin('subjects', 'subjects.id', '=', 'mcqs.subject_id')
            ->select(['mcqs.id as id', 'mcqs.question', 'subjects.name as subject_name'])
            ->orderBy('mcqs.id')
            ->chunkById(250, function ($mcqs): void {
                $seoRows = [];

                foreach ($mcqs as $mcq) {
                    $plainQuestion = trim(html_entity_decode(strip_tags(Str::markdown($mcq->question, ['html_input' => 'strip', 'allow_unsafe_links' => false])), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $baseSlug = Str::limit(Str::slug($plainQuestion), 180, '');
                    $question = $plainQuestion !== '' ? $plainQuestion : 'Practice question';
                    $subjectName = $mcq->subject_name ?: 'Competitive exams';

                    $seoRows[] = [
                        'id' => $mcq->id,
                        'slug' => ($baseSlug !== '' ? $baseSlug : 'question').'-'.$mcq->id,
                        'meta_title' => Str::limit($question, 46).' | PAKMCQSBANK',
                        'meta_description' => Str::limit('Practice this '.$subjectName.' MCQ: '.$question, 155),
                    ];
                }

                DB::table('mcqs')->upsert($seoRows, ['id'], ['slug', 'meta_title', 'meta_description']);
            }, 'mcqs.id', 'id');

        Schema::table('mcqs', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mcqs', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'meta_title', 'meta_description']);
        });
    }
};
