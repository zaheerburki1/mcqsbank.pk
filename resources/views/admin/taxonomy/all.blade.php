@extends('layouts.app')

@section('title', 'Manage classifications — PAKMCQSBANK.P')

@section('content')
<style>
    .taxonomy-section { margin: 24px 0; }
    .taxonomy-section h2 { margin: 0; color: var(--navy); }
    .taxonomy-section > .muted { margin: 4px 0 16px; }
    .taxonomy-create { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; align-items: end; margin-bottom: 18px; }
    .taxonomy-create .button { height: 46px; }
    .taxonomy-actions { display: flex; gap: 8px; align-items: flex-start; }
    .taxonomy-actions .button { padding: 7px 11px; font-size: 13px; white-space: nowrap; }
    .taxonomy-edit summary { list-style: none; }
    .taxonomy-edit summary::-webkit-details-marker { display: none; }
    .taxonomy-edit[open] { position: relative; }
    .taxonomy-edit-form { position: absolute; z-index: 2; right: 0; top: 38px; width: min(340px, 78vw); display: grid; gap: 10px; padding: 16px; background: white; border: 1px solid var(--line); border-radius: 12px; box-shadow: 0 12px 32px #18304d20; }
    .taxonomy-edit-form input, .taxonomy-edit-form select { width: 100%; }
    .taxonomy-edit-form .button { justify-self: start; }
    .taxonomy-description { min-width: 150px; color: var(--muted); }
    @media(max-width: 760px) { .taxonomy-create { grid-template-columns: 1fr; } }
</style>

<div class="wrap page">
    <div class="adminbar">
        <div>
            <div class="eyebrow">Admin panel</div>
            <h1 class="page-title">Classifications</h1>
            <p class="muted">Manage Fields, Subjects, and Units / Chapters separately.</p>
        </div>
        <a class="button light" href="{{ route('admin.mcqs.index') }}">Back to MCQs</a>
    </div>

    @if(session('status'))
        <div class="alert">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="alert errors">{{ $errors->first() }}</div>
    @endif

    <section class="panel taxonomy-section">
        <h2>Fields</h2>
        <p class="muted">Top-level subject areas.</p>

        <form class="taxonomy-create" method="post" action="{{ route('admin.taxonomy.store', 'fields') }}">
            @csrf
            <div class="field">
                <label for="field-name">Field name</label>
                <input id="field-name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Computer Science">
            </div>
            <div class="field">
                <label for="field-description">Description (optional)</label>
                <input id="field-description" name="description" value="{{ old('description') }}" maxlength="2000">
            </div>
            <button class="button">Add field</button>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Field</th><th>Description</th><th>Subjects</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($fields as $field)
                        <tr>
                            <td>{{ $field->name }}</td>
                            <td class="taxonomy-description">{{ $field->description ?: '—' }}</td>
                            <td>{{ $field->subjects->count() }}</td>
                            <td>
                                <div class="taxonomy-actions">
                                    <details class="taxonomy-edit">
                                        <summary class="button light">Edit</summary>
                                        <form class="taxonomy-edit-form" method="post" action="{{ route('admin.taxonomy.update', ['fields', $field->id]) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="field">
                                                <label for="field-name-{{ $field->id }}">Field name</label>
                                                <input id="field-name-{{ $field->id }}" name="name" value="{{ $field->name }}" required maxlength="120">
                                            </div>
                                            <div class="field">
                                                <label for="field-description-{{ $field->id }}">Description</label>
                                                <input id="field-description-{{ $field->id }}" name="description" value="{{ $field->description }}" maxlength="2000">
                                            </div>
                                            <button class="button">Save changes</button>
                                        </form>
                                    </details>
                                    <form method="post" action="{{ route('admin.taxonomy.destroy', ['fields', $field->id]) }}" onsubmit="return confirm('Delete this field and its subjects and units / chapters?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">No fields added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel taxonomy-section">
        <h2>Subjects</h2>
        <p class="muted">Each subject belongs to a field.</p>

        <form class="taxonomy-create" method="post" action="{{ route('admin.taxonomy.store', 'subjects') }}">
            @csrf
            <div class="field">
                <label for="subject-field">Field</label>
                <select id="subject-field" name="field_id" required>
                    <option value="">Choose a field</option>
                    @foreach($fields as $field)
                        <option value="{{ $field->id }}" @selected(old('field_id') == $field->id)>{{ $field->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="subject-name">Subject name</label>
                <input id="subject-name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Database">
            </div>
            <div class="field">
                <label for="subject-description">Description (optional)</label>
                <input id="subject-description" name="description" value="{{ old('description') }}" maxlength="2000">
            </div>
            <button class="button">Add subject</button>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Subject</th><th>Field</th><th>Units / Chapters</th><th>Description</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($subjects as $subject)
                        <tr>
                            <td>{{ $subject->name }}</td>
                            <td>{{ $subject->field->name }}</td>
                            <td>{{ $subject->units->count() }}</td>
                            <td class="taxonomy-description">{{ $subject->description ?: '—' }}</td>
                            <td>
                                <div class="taxonomy-actions">
                                    <details class="taxonomy-edit">
                                        <summary class="button light">Edit</summary>
                                        <form class="taxonomy-edit-form" method="post" action="{{ route('admin.taxonomy.update', ['subjects', $subject->id]) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="field">
                                                <label for="subject-field-{{ $subject->id }}">Field</label>
                                                <select id="subject-field-{{ $subject->id }}" name="field_id" required>
                                                    @foreach($fields as $field)
                                                        <option value="{{ $field->id }}" @selected($subject->field_id === $field->id)>{{ $field->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="field">
                                                <label for="subject-name-{{ $subject->id }}">Subject name</label>
                                                <input id="subject-name-{{ $subject->id }}" name="name" value="{{ $subject->name }}" required maxlength="120">
                                            </div>
                                            <div class="field">
                                                <label for="subject-description-{{ $subject->id }}">Description</label>
                                                <input id="subject-description-{{ $subject->id }}" name="description" value="{{ $subject->description }}" maxlength="2000">
                                            </div>
                                            <button class="button">Save changes</button>
                                        </form>
                                    </details>
                                    <form method="post" action="{{ route('admin.taxonomy.destroy', ['subjects', $subject->id]) }}" onsubmit="return confirm('Delete this subject and its units / chapters?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Add a field first, then create subjects here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel taxonomy-section">
        <h2>Units / Chapters</h2>
        <p class="muted">Each unit or chapter belongs to a subject.</p>

        <form class="taxonomy-create" method="post" action="{{ route('admin.taxonomy.store', 'units') }}">
            @csrf
            <div class="field">
                <label for="unit-subject">Subject</label>
                <select id="unit-subject" name="subject_id" required>
                    <option value="">Choose a subject</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>{{ $subject->field->name }} → {{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="unit-name">Unit / Chapter name</label>
                <input id="unit-name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Normalization">
            </div>
            <div class="field">
                <label for="unit-description">Description (optional)</label>
                <input id="unit-description" name="description" value="{{ old('description') }}" maxlength="2000">
            </div>
            <button class="button">Add unit / chapter</button>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Unit / Chapter</th><th>Field</th><th>Subject</th><th>Description</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($units as $unit)
                        <tr>
                            <td>{{ $unit->name }}</td>
                            <td>{{ $unit->subject->field->name }}</td>
                            <td>{{ $unit->subject->name }}</td>
                            <td class="taxonomy-description">{{ $unit->description ?: '—' }}</td>
                            <td>
                                <div class="taxonomy-actions">
                                    <details class="taxonomy-edit">
                                        <summary class="button light">Edit</summary>
                                        <form class="taxonomy-edit-form" method="post" action="{{ route('admin.taxonomy.update', ['units', $unit->id]) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="field">
                                                <label for="unit-subject-{{ $unit->id }}">Subject</label>
                                                <select id="unit-subject-{{ $unit->id }}" name="subject_id" required>
                                                    @foreach($subjects as $subject)
                                                        <option value="{{ $subject->id }}" @selected($unit->subject_id === $subject->id)>{{ $subject->field->name }} → {{ $subject->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="field">
                                                <label for="unit-name-{{ $unit->id }}">Unit / Chapter name</label>
                                                <input id="unit-name-{{ $unit->id }}" name="name" value="{{ $unit->name }}" required maxlength="120">
                                            </div>
                                            <div class="field">
                                                <label for="unit-description-{{ $unit->id }}">Description</label>
                                                <input id="unit-description-{{ $unit->id }}" name="description" value="{{ $unit->description }}" maxlength="2000">
                                            </div>
                                            <button class="button">Save changes</button>
                                        </form>
                                    </details>
                                    <form method="post" action="{{ route('admin.taxonomy.destroy', ['units', $unit->id]) }}" onsubmit="return confirm('Delete this unit / chapter?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Add a subject first, then create units or chapters here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
