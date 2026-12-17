@extends('layouts.app')

@section('title', 'Classifications · PAKMCQSBANK')

@section('content')
<main class="container-page py-8 sm:py-10">
    @php
        $labels = ['fields' => 'Fields', 'subjects' => 'Subjects', 'units' => 'Units'];
        $singular = ['fields' => 'Field', 'subjects' => 'Subject', 'units' => 'Unit'][$type];
        $nameLabel = $singular.' name';
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-brand-700">Admin panel</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-ink-900">Classifications</h1>
            <p class="mt-2 max-w-2xl text-slate-600">Manage the structure used to organize question bank content.</p>
        </div>
        <a class="button-secondary" href="{{ route('admin.mcqs.index') }}">Back to MCQs</a>
    </div>

    <nav class="mt-7 flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Classification sections">
        @foreach($labels as $key => $label)
            <a href="{{ route('admin.taxonomy.index', $key) }}" @class(['inline-flex min-h-11 items-center rounded-xl px-4 py-2.5 text-sm font-semibold transition', 'bg-brand-600 text-white shadow-sm' => $type === $key, 'text-slate-600 hover:bg-slate-50 hover:text-brand-700' => $type !== $key]) aria-current="{{ $type === $key ? 'page' : 'false' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if(session('status'))
        <div class="mt-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-700" role="status">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            <p class="font-semibold">Please review the highlighted information.</p>
            <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card mt-6" aria-labelledby="add-classification-title">
        <div class="mb-5">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Create</p>
            <h2 id="add-classification-title" class="mt-1 text-xl font-bold text-ink-900">Add {{ $singular }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $type === 'fields' ? 'Start a new top-level classification.' : ($type === 'subjects' ? 'Choose the field this subject belongs to.' : 'Choose a field first, then select one of its subjects.') }}</p>
        </div>

        <form method="post" action="{{ route('admin.taxonomy.store', $type) }}" @class(['grid gap-4 sm:grid-cols-2', 'lg:grid-cols-4' => $type === 'units', 'lg:grid-cols-3' => $type === 'subjects', 'lg:grid-cols-2' => $type === 'fields'])>
            @csrf
            @if($type === 'subjects' || $type === 'units')
                <div>
                    <label class="form-label" for="new-field">Field</label>
                    <select class="form-input" id="new-field" name="field_id" required>
                        <option value="">Choose a field</option>
                        @foreach($fields as $field)<option value="{{ $field->id }}" @selected(old('field_id') == $field->id)>{{ $field->name }}</option>@endforeach
                    </select>
                    @error('field_id')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            @endif
            @if($type === 'units')
                <div>
                    <label class="form-label" for="new-subject">Subject</label>
                    <select class="form-input" id="new-subject" name="subject_id" data-subject-select data-options-url="{{ route('admin.taxonomy.options', ['subjects', '__PARENT__']) }}" required disabled>
                        <option value="">Choose a field first</option>
                    </select>
                    @error('subject_id')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            @endif
            <div>
                <label class="form-label" for="new-name">{{ $nameLabel }}</label>
                <input class="form-input" id="new-name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="{{ ['fields' => 'Computer Science', 'subjects' => 'Database', 'units' => 'Normalization'][$type] }}">
                @error('name')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex items-end">
                <button class="button-primary w-full sm:w-auto">Add {{ strtolower($singular) }}</button>
            </div>
        </form>
    </section>

    <section class="mt-8" aria-labelledby="classification-list-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="classification-list-title" class="text-xl font-bold text-ink-900">All {{ $labels[$type] }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ number_format($items->total()) }} {{ strtolower($singular) }}{{ $items->total() === 1 ? '' : 's' }} in the catalog</p>
            </div>
            <form method="get" action="{{ route('admin.taxonomy.index', $type) }}" class="flex w-full gap-2 sm:w-auto">
                <label class="sr-only" for="taxonomy-search">Search {{ strtolower($labels[$type]) }}</label>
                <input class="form-input min-w-0 sm:w-72" id="taxonomy-search" type="search" name="q" value="{{ $search }}" placeholder="Search {{ strtolower($labels[$type]) }}...">
                <button class="button-secondary">Search</button>
                @if($search !== '')<a class="button-secondary" href="{{ route('admin.taxonomy.index', $type) }}">Clear</a>@endif
            </form>
        </div>

        <div class="table-shell">
            <table class="data-table">
                <thead><tr>
                    <th scope="col">#</th><th scope="col">{{ $singular }}</th>
                    @if($type === 'subjects')<th scope="col">Field</th>@elseif($type === 'units')<th scope="col">Field</th><th scope="col">Subject</th>@endif
                    @if($type === 'fields')<th scope="col">Subjects</th>@elseif($type === 'subjects')<th scope="col">Units</th>@else<th scope="col">MCQs</th>@endif
                    <th scope="col">Date created</th><th scope="col" class="text-right">Actions</th>
                </tr></thead>
                <tbody>
                    @forelse($items as $item)
                        @php
                            $parentFieldId = $type === 'units' ? $item->subject->field_id : null;
                            $selectedSubjectId = $type === 'units' ? $item->subject_id : null;
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap text-slate-500">{{ $items->firstItem() + $loop->index }}</td>
                            <td class="min-w-40"><span class="font-semibold text-ink-900">{{ $item->name }}</span></td>
                            @if($type === 'subjects')<td><span class="badge">{{ $item->field->name }}</span></td>
                            @elseif($type === 'units')<td><span class="badge">{{ $item->subject->field->name }}</span></td><td>{{ $item->subject->name }}</td>@endif
                            @if($type === 'fields')<td>{{ number_format($item->subjects_count) }}</td>@elseif($type === 'subjects')<td>{{ number_format($item->units_count) }}</td>@else<td>{{ number_format($item->mcqs_count) }}</td>@endif
                            <td class="whitespace-nowrap text-slate-500">{{ $item->created_at?->format('M j, Y') ?? '—' }}</td>
                            <td>
                                <div class="flex flex-wrap justify-end gap-2">
                                    <details class="group relative">
                                        <summary class="button-secondary min-h-10 cursor-pointer list-none !px-3 !py-2 [&::-webkit-details-marker]:hidden">Edit</summary>
                                        <form method="post" action="{{ route('admin.taxonomy.update', [$type, $item->id]) }}" class="absolute right-0 z-20 mt-2 grid w-[min(22rem,calc(100vw-3rem))] gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-xl">
                                            @csrf @method('PUT')
                                            @if($type === 'subjects')
                                                <div><label class="form-label" for="edit-field-{{ $item->id }}">Field</label><select class="form-input" id="edit-field-{{ $item->id }}" name="field_id" required>@foreach($fields as $field)<option value="{{ $field->id }}" @selected($item->field_id === $field->id)>{{ $field->name }}</option>@endforeach</select></div>
                                            @elseif($type === 'units')
                                                <div><label class="form-label" for="edit-field-{{ $item->id }}">Field</label><select class="form-input" id="edit-field-{{ $item->id }}" name="field_id" data-parent-select data-target="edit-subject-{{ $item->id }}" data-selected="{{ $selectedSubjectId }}" data-options-url="{{ route('admin.taxonomy.options', ['subjects', '__PARENT__']) }}" required>@foreach($fields as $field)<option value="{{ $field->id }}" @selected($parentFieldId === $field->id)>{{ $field->name }}</option>@endforeach</select></div>
                                                <div><label class="form-label" for="edit-subject-{{ $item->id }}">Subject</label><select class="form-input" id="edit-subject-{{ $item->id }}" name="subject_id" data-subject-select data-options-url="{{ route('admin.taxonomy.options', ['subjects', '__PARENT__']) }}" required><option value="{{ $selectedSubjectId }}">{{ $item->subject->name }}</option></select></div>
                                            @endif
                                            <div><label class="form-label" for="edit-name-{{ $item->id }}">{{ $nameLabel }}</label><input class="form-input" id="edit-name-{{ $item->id }}" name="name" value="{{ $item->name }}" required maxlength="120"></div>
                                            <div><label class="form-label" for="edit-description-{{ $item->id }}">Description (optional)</label><textarea class="form-input" id="edit-description-{{ $item->id }}" name="description" rows="2" maxlength="2000">{{ $item->description }}</textarea></div>
                                            <button class="button-primary justify-self-start">Save changes</button>
                                        </form>
                                    </details>
                                    <form method="post" action="{{ route('admin.taxonomy.destroy', [$type, $item->id]) }}" onsubmit="return confirm('Delete this {{ strtolower($singular) }}? This action cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button class="button-danger min-h-10 !px-3 !py-2">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $type === 'units' ? 7 : ($type === 'fields' ? 5 : 6) }}" class="px-4 py-12 text-center">
                            <p class="font-semibold text-ink-900">{{ $search !== '' ? 'No matching '.$labels[$type].' found' : 'No '.$labels[$type].' yet' }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $search !== '' ? 'Try a different search term.' : 'Use the form above to add the first '.strtolower($singular).'.' }}</p>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())<div class="mt-5">{{ $items->links() }}</div>@endif
    </section>
</main>

<script>
    (() => {
        const fillSubjects = async (fieldSelect, subjectSelect, selected = '') => {
            const fieldId = fieldSelect.value;
            subjectSelect.replaceChildren(new Option(fieldId ? 'Loading subjects…' : 'Choose a field first', ''));
            subjectSelect.disabled = !fieldId;
            if (!fieldId) return;
            try {
                const url = subjectSelect.dataset.optionsUrl.replace('__PARENT__', fieldId);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Could not load subjects');
                const subjects = await response.json();
                subjectSelect.replaceChildren(new Option(subjects.length ? 'Choose a subject' : 'No subjects for this field', ''));
                subjects.forEach(subject => subjectSelect.add(new Option(subject.name, subject.id, false, String(subject.id) === String(selected))));
                subjectSelect.disabled = subjects.length === 0;
            } catch {
                subjectSelect.replaceChildren(new Option('Subjects could not be loaded', ''));
                subjectSelect.disabled = true;
            }
        };

        document.querySelectorAll('[data-subject-select]').forEach(select => {
            const field = select.form.querySelector('[name="field_id"]');
            if (!field) return;
            field.addEventListener('change', () => fillSubjects(field, select));
            if (field.value && select.id !== 'new-subject') {
                const selected = select.dataset.optionsUrl.includes('__PARENT__') ? select.querySelector('option')?.value : '';
                fillSubjects(field, select, selected);
            } else if (field.value && select.id === 'new-subject') {
                fillSubjects(field, select, @json(old('subject_id', '')));
            }
        });
    })();
</script>
@endsection
