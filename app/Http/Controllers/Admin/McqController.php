<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Examination;
use App\Models\Field;
use App\Models\Mcq;
use App\Models\Subject;
use App\Models\Unit;
use Illuminate\Http\Request;

class McqController extends Controller
{
    public function index(Request $request)
    {
        $query = Mcq::with(['field', 'subject', 'unit', 'examination']);
        foreach (['field_id', 'subject_id', 'unit_id'] as $filter) if ($request->filled($filter)) $query->where($filter, $request->integer($filter));
        return view('admin.mcqs.index', ['mcqs' => $query->latest()->paginate(15)->withQueryString(), 'fields' => Field::orderBy('name')->get(), 'subjects' => Subject::orderBy('name')->get(), 'units' => Unit::orderBy('name')->get()]);
    }
    public function create() { return view('admin.mcqs.form', ['mcq' => new Mcq(), 'fields' => Field::orderBy('name')->get(), 'subjects' => Subject::orderBy('name')->get(), 'units' => Unit::orderBy('name')->get(), 'exams' => Examination::orderBy('name')->get()]); }
    public function store(Request $request) { $mcq = Mcq::create($this->validated($request)); return redirect()->route('admin.mcqs.index')->with('status', 'MCQ added.'); }
    public function edit(Mcq $mcq) { return view('admin.mcqs.form', ['mcq' => $mcq, 'fields' => Field::orderBy('name')->get(), 'subjects' => Subject::where('field_id', $mcq->field_id)->orderBy('name')->get(), 'units' => Unit::where('subject_id', $mcq->subject_id)->orderBy('name')->get(), 'exams' => Examination::orderBy('name')->get()]); }
    public function update(Request $request, Mcq $mcq) { $mcq->update($this->validated($request)); return redirect()->route('admin.mcqs.index')->with('status', 'MCQ updated.'); }
    public function destroy(Mcq $mcq) { $mcq->delete(); return redirect()->route('admin.mcqs.index')->with('status', 'MCQ deleted.'); }
    private function validated(Request $request): array
    {
        $data = $request->validate(['question' => ['required', 'string', 'max:2000'], 'option_a' => ['required', 'string', 'max:500'], 'option_b' => ['required', 'string', 'max:500'], 'option_c' => ['required', 'string', 'max:500'], 'option_d' => ['required', 'string', 'max:500'], 'correct_option' => ['required', 'in:A,B,C,D'], 'explanation' => ['nullable', 'string', 'max:4000'], 'field_id' => ['required', 'exists:fields,id'], 'subject_id' => ['required', 'exists:subjects,id'], 'unit_id' => ['required', 'exists:units,id'], 'examination_id' => ['nullable', 'exists:examinations,id'], 'published' => ['nullable', 'boolean']]);
        validator($data, [])->after(function ($validator) use ($data) {
            if (! Subject::where('id', $data['subject_id'])->where('field_id', $data['field_id'])->exists()) $validator->errors()->add('subject_id', 'Select a subject from the chosen field.');
            if (! \App\Models\Unit::where('id', $data['unit_id'])->where('subject_id', $data['subject_id'])->exists()) $validator->errors()->add('unit_id', 'Select a unit from the chosen subject.');
        })->validate();
        $data['published'] = $request->boolean('published');
        return $data;
    }
}
