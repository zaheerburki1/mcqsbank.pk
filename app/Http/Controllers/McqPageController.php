<?php

namespace App\Http\Controllers;

use App\Models\Mcq;
use Illuminate\View\View;

class McqPageController extends Controller
{
    public function show(Mcq $mcq): View
    {
        abort_unless($mcq->published, 404);

        return view('mcqs.show', [
            'mcq' => $mcq->load(['subject', 'topic', 'options', 'examinations']),
            'correctOption' => $mcq->correctOption()->first(),
            'plainQuestion' => $mcq->plainQuestion(),
        ]);
    }
}
