<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcq_favorites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mcq_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'mcq_id']);
            $table->index(['mcq_id', 'user_id']);
        });

        Schema::create('daily_quizzes', function (Blueprint $table): void {
            $table->id();
            $table->date('quiz_date')->unique();
            $table->foreignId('practice_test_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('question_imports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk', 32)->default('local');
            $table->string('file_path');
            $table->string('status', 16)->default('queued')->index();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->json('errors')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_imports');
        Schema::dropIfExists('daily_quizzes');
        Schema::dropIfExists('mcq_favorites');
    }
};
