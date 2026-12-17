<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_tests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('examination_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('type', 16)->default('practice')->index();
            $table->string('selection_mode', 16)->default('fixed');
            $table->unsignedSmallInteger('question_count')->default(0);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->decimal('positive_marks', 8, 2)->default(1);
            $table->decimal('negative_marks', 8, 2)->default(0);
            $table->decimal('pass_mark', 8, 2)->nullable();
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_options')->default(false);
            $table->boolean('published')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestamps();
            $table->index(['type', 'published', 'published_at']);
        });

        Schema::create('test_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practice_test_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mcq_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('position');
            $table->decimal('marks', 8, 2)->nullable();
            $table->timestamps();
            $table->unique(['practice_test_id', 'position']);
            $table->unique(['practice_test_id', 'mcq_id']);
        });

        Schema::create('test_subject', function (Blueprint $table): void {
            $table->foreignId('practice_test_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->primary(['practice_test_id', 'subject_id']);
        });

        Schema::create('test_topic', function (Blueprint $table): void {
            $table->foreignId('practice_test_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->primary(['practice_test_id', 'topic_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_topic');
        Schema::dropIfExists('test_subject');
        Schema::dropIfExists('test_questions');
        Schema::dropIfExists('practice_tests');
    }
};
