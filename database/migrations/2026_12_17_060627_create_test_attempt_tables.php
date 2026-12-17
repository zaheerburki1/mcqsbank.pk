<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practice_test_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('in_progress')->index();
            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->decimal('score', 10, 2)->default(0);
            $table->decimal('maximum_score', 10, 2)->default(0);
            $table->unsignedSmallInteger('correct_count')->default(0);
            $table->unsignedSmallInteger('incorrect_count')->default(0);
            $table->unsignedSmallInteger('unanswered_count')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'status', 'submitted_at']);
            $table->index(['practice_test_id', 'status']);
        });

        Schema::create('attempt_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('test_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mcq_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('position');
            $table->text('question_snapshot');
            $table->decimal('marks_available', 8, 2);
            $table->timestamps();
            $table->unique(['test_attempt_id', 'position']);
            $table->index(['test_attempt_id', 'mcq_id']);
        });

        Schema::create('attempt_question_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attempt_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mcq_option_id')->nullable()->constrained('mcq_options')->nullOnDelete();
            $table->string('label', 1);
            $table->text('text_snapshot');
            $table->unsignedTinyInteger('position');
            $table->boolean('is_correct_snapshot');
            $table->timestamps();
            $table->unique(['attempt_question_id', 'position']);
            $table->unique(['attempt_question_id', 'label']);
        });

        Schema::create('attempt_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attempt_question_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('attempt_question_option_id')->nullable()->constrained('attempt_question_options')->nullOnDelete();
            $table->boolean('is_correct')->nullable();
            $table->decimal('marks_awarded', 8, 2)->default(0);
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_answers');
        Schema::dropIfExists('attempt_question_options');
        Schema::dropIfExists('attempt_questions');
        Schema::dropIfExists('test_attempts');
    }
};
