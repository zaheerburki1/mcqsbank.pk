<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Field;
use App\Models\Subject;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TaxonomyController extends Controller
{
    private function model(string $type): string
    {
        return match ($type) {
            'fields' => Field::class, 'subjects' => Subject::class, 'units' => Unit::class, default => abort(404)
        };
    }

    public function index(string $type = 'all')
    {
        if ($type === 'all') {
            return view('admin.taxonomy.all', [
                'fields' => Field::with('subjects.units')->orderBy('name')->get(),
                'subjects' => Subject::with(['field', 'units'])->orderBy('name')->get(),
                'units' => Unit::with('subject.field')->orderBy('name')->get(),
            ]);
        }
        $model = $this->model($type);
        $items = $model::query()->with(match ($type) {
            'subjects' => ['field'], 'units' => ['subject.field'], default => []
        })->orderBy('name')->paginate(15);

        return view('admin.taxonomy.index', ['type' => $type, 'items' => $items, 'fields' => Field::orderBy('name')->get(), 'subjects' => Subject::with('field')->orderBy('name')->get(), 'hierarchy' => Field::with(['subjects.units'])->orderBy('name')->get()]);
    }

    public function store(Request $request, string $type)
    {
        $data = $this->validated($request, $type);
        $this->model($type)::create($data);

        return back()->with('status', ucfirst(rtrim($type, 's')).' added.');
    }

    public function update(Request $request, string $type, int $id)
    {
        $data = $this->validated($request, $type);
        $this->model($type)::findOrFail($id)->update($data);

        return back()->with('status', ucfirst(rtrim($type, 's')).' updated.');
    }

    public function destroy(string $type, int $id)
    {
        $this->model($type)::findOrFail($id)->delete();

        return back()->with('status', 'Classification deleted.');
    }

    public function options(string $type, int $parent)
    {
        return response()->json(match ($type) {
            'subjects' => Subject::where('field_id', $parent)->orderBy('name')->get(['id', 'name']),
            'units' => Unit::where('subject_id', $parent)->orderBy('name')->get(['id', 'name']),
            default => abort(404),
        });
    }

    private function validated(Request $request, string $type): array
    {
        $itemId = $request->route('id');
        $table = $type === 'units' ? 'topics' : $type;
        $uniqueName = Rule::unique($table, 'name')->ignore($itemId);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', $uniqueName],
            'description' => ['nullable', 'string', 'max:2000'],
            'field_id' => [$type === 'subjects' ? 'required' : 'nullable', 'exists:fields,id'],
            'subject_id' => [$type === 'units' ? 'required' : 'nullable', 'exists:subjects,id'],
        ]);
        $data['slug'] = Str::slug($data['name']);

        return $data;
    }
}
