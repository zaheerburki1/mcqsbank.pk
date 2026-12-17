<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id(); $table->string('name')->unique(); $table->string('slug')->unique(); $table->text('description')->nullable(); $table->timestamps();
        });
        Schema::create('examinations', function (Blueprint $table) {
            $table->id(); $table->string('name')->unique(); $table->string('slug')->unique(); $table->text('description')->nullable(); $table->timestamps();
        });
        Schema::create('mcqs', function (Blueprint $table) {
            $table->id(); $table->text('question');
            foreach (['a', 'b', 'c', 'd'] as $option) $table->string('option_'.$option, 500);
            $table->char('correct_option', 1); $table->text('explanation')->nullable();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('examination_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('published')->default(false)->index(); $table->timestamps();
            $table->index(['subject_id', 'published']); $table->index(['examination_id', 'published']);
        });
    }
    public function down(): void { Schema::dropIfExists('mcqs'); Schema::dropIfExists('examinations'); Schema::dropIfExists('subjects'); }
};
