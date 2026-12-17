<?php

namespace App\Http\Controllers;

use App\Models\Examination;
use App\Models\Mcq;
use App\Models\Subject;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        return view('home', [
            'subjects' => Subject::withCount(['mcqs' => fn ($q) => $q->where('published', true)])->orderBy('name')->take(8)->get(),
            'exams' => Examination::withCount(['mcqs' => fn ($q) => $q->where('published', true)])->orderBy('name')->take(6)->get(),
            'mcqs' => Mcq::with(['subject', 'examination'])->where('published', true)->latest()->take(5)->get(),
            'total' => Mcq::where('published', true)->count(),
        ]);
    }

    public function mcqs(Request $request)
    {
        $query = Mcq::with(['subject', 'examination'])->where('published', true);
        if ($search = $request->string('q')->trim()->toString()) $query->where('question', 'like', "%{$search}%");
        if ($request->filled('subject')) $query->where('subject_id', $request->integer('subject'));
        if ($request->filled('exam')) $query->where('examination_id', $request->integer('exam'));
        return view('mcqs.index', ['mcqs' => $query->latest()->paginate(12)->withQueryString(), 'subjects' => Subject::orderBy('name')->get(), 'exams' => Examination::orderBy('name')->get()]);
    }

    public function answer(Mcq $mcq)
    {
        abort_unless($mcq->published, 404);
        $options = ['A' => $mcq->option_a, 'B' => $mcq->option_b, 'C' => $mcq->option_c, 'D' => $mcq->option_d];

        return response()->json([
            'correct_option' => $mcq->correct_option,
            'answer' => $options[$mcq->correct_option] ?? null,
        ]);
    }

    public function explanation(Mcq $mcq)
    {
        abort_unless($mcq->published, 404);

        return response()->json(['explanation' => $mcq->explanation]);
    }

    public function subjects() { return view('subjects.index', ['subjects' => Subject::withCount(['mcqs' => fn ($q) => $q->where('published', true)])->orderBy('name')->get()]); }
    public function subject(Subject $subject) { return view('category', ['title' => $subject->name, 'description' => $subject->description, 'mcqs' => $subject->mcqs()->with(['subject', 'examination'])->where('published', true)->latest()->paginate(12)]); }
    public function exams() { return view('exams.index', ['exams' => Examination::withCount(['mcqs' => fn ($q) => $q->where('published', true)])->orderBy('name')->get()]); }
    public function exam(Examination $exam) { return view('category', ['title' => $exam->name, 'description' => $exam->description, 'mcqs' => $exam->mcqs()->with(['subject', 'examination'])->where('published', true)->latest()->paginate(12)]); }
}
