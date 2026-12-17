<?php

namespace App\Imports;

use App\Models\Examination;
use App\Models\Field;
use App\Models\Mcq;
use App\Models\QuestionImport;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class McqsImport implements ToCollection, WithHeadingRow
{
    /** @var list<string> */
    public array $errors = [];

    public int $importedRows = 0;

    public function __construct(public User $user, public QuestionImport $record) {}

    public function collection(Collection $rows): void
    {
        $this->record->update(['status' => 'processing', 'started_at' => now(), 'total_rows' => $rows->count()]);

        foreach ($rows as $index => $row) {
            $data = $row->toArray();
            $validator = Validator::make($data, [
                'question' => ['required', 'string', 'max:5000'],
                'option_a' => ['required', 'string', 'max:1000'],
                'option_b' => ['required', 'string', 'max:1000'],
                'option_c' => ['required', 'string', 'max:1000'],
                'option_d' => ['required', 'string', 'max:1000'],
                'correct_option' => ['required', 'in:A,B,C,D'],
                'subject' => ['required', 'string'],
                'field' => ['nullable', 'string'],
                'difficulty' => ['nullable', 'in:easy,medium,hard'],
                'published' => ['nullable', 'in:0,1'],
            ]);

            if ($validator->fails()) {
                $this->errors[] = 'Row '.($index + 2).': '.$validator->errors()->first();

                continue;
            }

            $subject = Subject::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['subject']))])->first();
            $field = ! empty($data['field'])
                ? Field::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['field']))])->first()
                : null;
            $topic = ! empty($data['unit']) && $subject
                ? Topic::query()->where('subject_id', $subject->id)->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['unit']))])->first()
                : null;

            if (! $subject || (! empty($data['field']) && (! $field || $subject->field_id !== $field->id)) || (! empty($data['unit']) && ! $topic)) {
                $this->errors[] = 'Row '.($index + 2).': Field, subject, or unit/chapter was not found or does not match.';

                continue;
            }

            if (Mcq::query()->where('subject_id', $subject->id)->whereRaw('LOWER(TRIM(question)) = ?', [mb_strtolower(trim($data['question']))])->exists()) {
                $this->errors[] = 'Row '.($index + 2).': This question already exists in the selected subject.';

                continue;
            }

            DB::transaction(function () use ($data, $subject, $topic): void {
                $mcq = Mcq::create([
                    'question' => trim($data['question']),
                    'explanation' => $data['explanation'] ?? null,
                    'subject_id' => $subject->id,
                    'topic_id' => $topic?->id,
                    'difficulty' => $data['difficulty'] ?: 'medium',
                    'created_by' => $this->user->id,
                    'published' => (string) ($data['published'] ?? '0') === '1',
                ]);

                foreach (['A', 'B', 'C', 'D'] as $position => $label) {
                    $mcq->options()->create([
                        'label' => $label,
                        'text' => trim($data['option_'.strtolower($label)]),
                        'position' => $position + 1,
                        'is_correct' => strtoupper(trim($data['correct_option'])) === $label,
                    ]);
                }

                $examNames = array_filter(array_map('trim', explode('|', (string) ($data['examinations'] ?? ''))));
                $examIds = Examination::query()->whereIn('name', $examNames)->pluck('id');
                $mcq->examinations()->sync($examIds);
            });

            $this->importedRows++;
        }

        $this->record->update([
            'status' => $this->errors === [] ? 'completed' : ($this->importedRows > 0 ? 'completed' : 'failed'),
            'imported_rows' => $this->importedRows,
            'failed_rows' => count($this->errors),
            'errors' => $this->errors,
            'finished_at' => now(),
        ]);
    }
}
