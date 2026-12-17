<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Field;
use App\Models\Subject;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TaxonomyController extends Controller
{
    private const TYPES = ['fields', 'subjects', 'units'];

    private function model(string $type): string
    {
        return match ($type) {
            'fields' => Field::class,
            'subjects' => Subject::class,
            'units' => Unit::class,
            default => abort(404),
        };
    }

    public function index(Request $request, string $type = 'fields')
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $query = $this->model($type)::query()->with(match ($type) {
            'subjects' => ['field'],
            'units' => ['subject.field'],
            default => [],
        });

        if ($type === 'fields') {
            $query->withCount('subjects');
        } elseif ($type === 'subjects') {
            $query->withCount('units');
        } else {
            $query->withCount('mcqs');
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search, $type): void {
                $builder->where('name', 'like', "%{$search}%");
                if ($type === 'subjects') {
                    $builder->orWhereHas('field', fn (Builder $parent) => $parent->where('name', 'like', "%{$search}%"));
                } elseif ($type === 'units') {
                    $builder->orWhereHas('subject', fn (Builder $subject) => $subject
                        ->where('name', 'like', "%{$search}%")
                        ->orWhereHas('field', fn (Builder $field) => $field->where('name', 'like', "%{$search}%")));
                }
            });
        }

        return view('admin.taxonomy.index', [
            'type' => $type,
            'items' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'fields' => Field::orderBy('name')->get(['id', 'name']),
            'search' => $search,
        ]);
    }

    public function store(Request $request, string $type)
    {
        $data = $this->validated($request, $type);
        $this->model($type)::create($data);

        return redirect()->route('admin.taxonomy.index', $type)->with('status', ucfirst(rtrim($type, 's')).' added.');
    }

    public function update(Request $request, string $type, int $id)
    {
        $item = $this->model($type)::findOrFail($id);
        $data = $this->validated($request, $type, $item->getKey());
        $item->update($data);

        return redirect()->route('admin.taxonomy.index', array_filter([
            'type' => $type,
            'q' => $request->query('q'),
        ], fn ($value) => $value !== null && $value !== ''))->with('status', ucfirst(rtrim($type, 's')).' updated.');
    }

    public function destroy(string $type, int $id)
    {
        $item = $this->model($type)::findOrFail($id);
        $children = match ($type) {
            'fields' => $item->subjects()->exists(),
            'subjects' => $item->units()->exists() || $item->mcqs()->exists(),
            'units' => $item->mcqs()->exists(),
        };

        if ($children) {
            return back()->with('error', match ($type) {
                'fields' => 'This field still contains subjects. Move or delete them before deleting the field.',
                'subjects' => 'This subject still contains units or MCQs. Move or delete them before deleting the subject.',
                'units' => 'This unit still has MCQs assigned to it. Move or delete them before deleting the unit.',
            });
        }

        $item->delete();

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

    private function validated(Request $request, string $type, ?int $itemId = null): array
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        $table = $type === 'units' ? 'topics' : $type;
        $nameRule = Rule::unique($table, 'name')->ignore($itemId);
        if ($type === 'units') {
            $nameRule->where('subject_id', $request->input('subject_id'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', $nameRule],
            'description' => ['nullable', 'string', 'max:2000'],
            'field_id' => [$type === 'subjects' || $type === 'units' ? 'required' : 'nullable', 'exists:fields,id'],
            'subject_id' => [$type === 'units' ? 'required' : 'nullable', Rule::exists('subjects', 'id')->where('field_id', $request->input('field_id'))],
        ]);

        $slugBase = Str::slug($validated['name']) ?: Str::random(8);
        $slugQuery = $this->model($type)::query()->where('slug', $slugBase);
        if ($type === 'units') {
            $slugQuery->where('subject_id', $validated['subject_id']);
        }
        if ($itemId) {
            $slugQuery->whereKeyNot($itemId);
        }
        $validated['slug'] = $slugQuery->exists() ? $slugBase.'-'.Str::lower(Str::random(6)) : $slugBase;

        unset($validated['field_id']);

        return $validated;
    }
}
