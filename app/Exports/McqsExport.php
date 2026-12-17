<?php

namespace App\Exports;

use App\Models\Mcq;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class McqsExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Enumerable
    {
        return Mcq::query()->with(['subject.field', 'topic', 'options', 'examinations'])->orderBy('id')->get();
    }

    public function headings(): array
    {
        return ['field', 'subject', 'unit', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation', 'examinations', 'difficulty', 'published'];
    }

    public function map($mcq): array
    {
        $options = $mcq->options->keyBy('label');

        return [
            $mcq->subject?->field?->name,
            $mcq->subject?->name,
            $mcq->topic?->name,
            $mcq->question,
            $options->get('A')?->text,
            $options->get('B')?->text,
            $options->get('C')?->text,
            $options->get('D')?->text,
            $options->firstWhere('is_correct', true)?->label,
            $mcq->explanation,
            $mcq->examinations->pluck('name')->implode('|'),
            $mcq->difficulty,
            $mcq->published ? 1 : 0,
        ];
    }
}
