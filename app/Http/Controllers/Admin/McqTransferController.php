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

class McqTransferController extends Controller
{
    public function export(Request $request): BinaryFileResponse
    {
        $format = $request->validate(['format' => ['nullable', 'in:csv,xlsx']])['format'] ?? 'xlsx';
        $writer = $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;

        return Excel::download(new McqsExport, 'pakmcqsbank-questions.'.$format, $writer);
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
