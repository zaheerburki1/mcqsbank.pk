<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('fields', function (Blueprint $table) { $table->id(); $table->string('name')->unique(); $table->string('slug')->unique(); $table->text('description')->nullable(); $table->timestamps(); });
        Schema::table('subjects', function (Blueprint $table) { $table->foreignId('field_id')->nullable()->after('id')->constrained()->cascadeOnDelete(); });
        Schema::create('units', function (Blueprint $table) { $table->id(); $table->foreignId('subject_id')->constrained()->cascadeOnDelete(); $table->string('name'); $table->string('slug'); $table->text('description')->nullable(); $table->timestamps(); $table->unique(['subject_id', 'slug']); });
        Schema::table('mcqs', function (Blueprint $table) {
            $table->foreignId('field_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->after('subject_id')->constrained()->nullOnDelete();
        });
        $fieldId = DB::table('fields')->insertGetId(['name' => 'General', 'slug' => 'general', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('subjects')->whereNull('field_id')->update(['field_id' => $fieldId]);
        DB::table('mcqs')->whereNotNull('subject_id')->update(['field_id' => $fieldId]);
        Schema::table('subjects', function (Blueprint $table) { $table->foreignId('field_id')->nullable(false)->change(); });
    }
    public function down(): void
    {
        Schema::table('mcqs', function (Blueprint $table) { $table->dropConstrainedForeignId('unit_id'); $table->dropConstrainedForeignId('field_id'); });
        Schema::dropIfExists('units');
        Schema::table('subjects', function (Blueprint $table) { $table->dropConstrainedForeignId('field_id'); });
        Schema::dropIfExists('fields');
    }
};
