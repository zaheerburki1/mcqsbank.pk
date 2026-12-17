<?php

namespace App\Http\Controllers\Admin;

use App\Exports\McqsExport;
use App\Http\Controllers\Controller;
use App\Imports\McqsImport;
use App\Models\QuestionImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class McqTransferController extends Controller
{
    public function export(Request $request): BinaryFileResponse
    {
        $format = $request->validate(['format' => ['nullable', 'in:csv,xlsx']])['format'] ?? 'xlsx';
        $writer = $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;

        return Excel::download(new McqsExport, 'pakmcqsbank-questions.'.$format, $writer);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['field', 'subject', 'unit', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation', 'examinations', 'difficulty', 'published'], ',', '"', '');
            fputcsv($stream, ['Computer Science', 'Database', 'Normalization', 'Which normal form removes partial dependencies?', '1NF', '2NF', '3NF', 'BCNF', 'B', 'Second normal form removes partial dependencies.', 'FPSC|PPSC', 'medium', '1'], ',', '"', '');
            fclose($stream);
        }, 'mcqs-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:20480']]);
        $file = $validated['file'];
        $path = $file->store('question-imports');
        $record = QuestionImport::create([
            'user_id' => $request->user()->id,
            'file_path' => $path,
            'status' => 'queued',
            'started_at' => now(),
        ]);
        $import = new McqsImport($request->user(), $record);

        try {
            Excel::import($import, $file);
        } catch (\Throwable $exception) {
            report($exception);
            $record->update([
                'status' => 'failed',
                'errors' => ['Import failed while reading the file. Check the template and file format.'],
                'failed_rows' => max(1, $record->total_rows),
                'finished_at' => now(),
            ]);
        }

        $record->refresh();

        return back()->with('status', "Import {$record->status}: {$record->imported_rows} rows imported, {$record->failed_rows} rows skipped.");
    }
}
