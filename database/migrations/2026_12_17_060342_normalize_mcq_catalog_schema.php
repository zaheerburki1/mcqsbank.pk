<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('topics')) {
            Schema::create('topics', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('slug');
                $table->text('description')->nullable();
                $table->string('meta_title')->nullable();
                $table->string('meta_description', 320)->nullable();
                $table->timestamps();
                $table->unique(['subject_id', 'slug']);
            });

            DB::table('units')->orderBy('id')->chunkById(500, function ($units): void {
                foreach ($units as $unit) {
                    DB::table('topics')->insert([
                        'id' => $unit->id,
                        'subject_id' => $unit->subject_id,
                        'name' => $unit->name,
                        'slug' => $unit->slug,
                        'description' => $unit->description,
                        'created_at' => $unit->created_at,
                        'updated_at' => $unit->updated_at,
                    ]);
                }
            });
        }

        if (! Schema::hasTable('mcq_options')) {
            Schema::create('mcq_options', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('mcq_id')->constrained()->cascadeOnDelete();
                $table->string('label', 1);
                $table->text('text');
                $table->unsignedTinyInteger('position');
                $table->boolean('is_correct')->default(false);
                $table->timestamps();
                $table->unique(['mcq_id', 'label']);
                $table->unique(['mcq_id', 'position']);
            });

            DB::table('mcqs')->orderBy('id')->chunkById(250, function ($mcqs): void {
                $options = [];

                foreach ($mcqs as $mcq) {
                    foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $label => $column) {
                        $options[] = [
                            'mcq_id' => $mcq->id,
                            'label' => $label,
                            'text' => $mcq->{$column},
                            'position' => ord($label) - ord('A') + 1,
                            'is_correct' => strtoupper((string) $mcq->correct_option) === $label,
                            'created_at' => $mcq->created_at,
                            'updated_at' => $mcq->updated_at,
                        ];
                    }
                }

                DB::table('mcq_options')->insert($options);
            });
        }

        if (! Schema::hasTable('examination_mcq')) {
            Schema::create('examination_mcq', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('examination_id')->constrained()->cascadeOnDelete();
                $table->foreignId('mcq_id')->constrained()->cascadeOnDelete();
                $table->unsignedSmallInteger('exam_year')->nullable();
                $table->timestamps();
                $table->unique(['examination_id', 'mcq_id']);
                $table->index(['mcq_id', 'examination_id']);
            });

            DB::table('mcqs')->whereNotNull('examination_id')->orderBy('id')->chunkById(500, function ($mcqs): void {
                $now = now();

                DB::table('examination_mcq')->insert($mcqs->map(fn ($mcq): array => [
                    'examination_id' => $mcq->examination_id,
                    'mcq_id' => $mcq->id,
                    'exam_year' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
        }

        if (! Schema::hasTable('tags')) {
            Schema::create('tags', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('mcq_tag')) {
            Schema::create('mcq_tag', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('mcq_id')->constrained()->cascadeOnDelete();
                $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
                $table->unique(['mcq_id', 'tag_id']);
                $table->index(['tag_id', 'mcq_id']);
            });
        }

        if (! Schema::hasColumn('mcqs', 'topic_id')) {
            Schema::table('mcqs', function (Blueprint $table): void {
                $table->foreignId('topic_id')->nullable()->after('subject_id')->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('mcqs', 'difficulty')) {
            Schema::table('mcqs', function (Blueprint $table): void {
                $table->string('difficulty', 16)->default('medium')->index();
            });
        }

        if (! Schema::hasColumn('mcqs', 'created_by')) {
            Schema::table('mcqs', function (Blueprint $table): void {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('mcqs', 'unit_id')) {
            DB::table('mcqs')->whereNotNull('unit_id')->update(['topic_id' => DB::raw('unit_id')]);
        }

        if (! Schema::hasColumn('subjects', 'meta_title')) {
            Schema::table('subjects', function (Blueprint $table): void {
                $table->string('meta_title')->nullable();
                $table->string('meta_description', 320)->nullable();
            });
        }

        if (! Schema::hasColumn('examinations', 'meta_title')) {
            Schema::table('examinations', function (Blueprint $table): void {
                $table->string('meta_title')->nullable();
                $table->string('meta_description', 320)->nullable();
            });
        }

        if (Schema::hasIndex('mcqs', 'mcqs_examination_id_published_index')) {
            Schema::table('mcqs', function (Blueprint $table): void {
                $table->dropIndex('mcqs_examination_id_published_index');
            });
        }

        Schema::table('mcqs', function (Blueprint $table): void {
            foreach (['field_id', 'unit_id', 'examination_id'] as $legacyForeignKey) {
                if (Schema::hasColumn('mcqs', $legacyForeignKey)) {
                    $table->dropConstrainedForeignId($legacyForeignKey);
                }
            }

            $legacyOptionColumns = array_values(array_filter(
                ['option_a', 'option_b', 'option_c', 'option_d', 'correct_option'],
                fn (string $column): bool => Schema::hasColumn('mcqs', $column),
            ));

            if ($legacyOptionColumns !== []) {
                $table->dropColumn($legacyOptionColumns);
            }
        });

        if (Schema::hasTable('units')) {
            Schema::drop('units');
        }
    }

    public function down(): void
    {
        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['subject_id', 'slug']);
        });

        DB::table('topics')->orderBy('id')->chunkById(500, function ($topics): void {
            foreach ($topics as $topic) {
                DB::table('units')->insert([
                    'id' => $topic->id,
                    'subject_id' => $topic->subject_id,
                    'name' => $topic->name,
                    'slug' => $topic->slug,
                    'description' => $topic->description,
                    'created_at' => $topic->created_at,
                    'updated_at' => $topic->updated_at,
                ]);
            }
        });

        Schema::table('mcqs', function (Blueprint $table): void {
            $table->foreignId('field_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('examination_id')->nullable()->constrained()->nullOnDelete();
            $table->string('option_a', 500)->default('');
            $table->string('option_b', 500)->default('');
            $table->string('option_c', 500)->default('');
            $table->string('option_d', 500)->default('');
            $table->char('correct_option', 1)->default('A');
        });

        DB::table('mcqs')->orderBy('id')->chunkById(250, function ($mcqs): void {
            foreach ($mcqs as $mcq) {
                $subject = $mcq->subject_id === null ? null : DB::table('subjects')->where('id', $mcq->subject_id)->first();
                $examinationId = DB::table('examination_mcq')->where('mcq_id', $mcq->id)->orderBy('id')->value('examination_id');
                $options = DB::table('mcq_options')->where('mcq_id', $mcq->id)->orderBy('position')->get()->keyBy('label');

                DB::table('mcqs')->where('id', $mcq->id)->update([
                    'field_id' => $subject?->field_id,
                    'unit_id' => $mcq->topic_id,
                    'examination_id' => $examinationId,
                    'option_a' => $options->get('A')?->text ?? '',
                    'option_b' => $options->get('B')?->text ?? '',
                    'option_c' => $options->get('C')?->text ?? '',
                    'option_d' => $options->get('D')?->text ?? '',
                    'correct_option' => $options->firstWhere('is_correct', true)?->label ?? 'A',
                ]);
            }
        });

        Schema::table('mcqs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('topic_id');
            $table->dropColumn('difficulty');
            $table->dropConstrainedForeignId('created_by');
        });

        Schema::dropIfExists('mcq_tag');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('examination_mcq');
        Schema::dropIfExists('mcq_options');
        Schema::dropIfExists('topics');

        Schema::table('subjects', function (Blueprint $table): void {
            $table->dropColumn(['meta_title', 'meta_description']);
        });

        Schema::table('examinations', function (Blueprint $table): void {
            $table->dropColumn(['meta_title', 'meta_description']);
        });
    }
};
