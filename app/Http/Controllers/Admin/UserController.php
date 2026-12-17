<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()->when($request->filled('q'), function ($query) use ($request): void {
            $term = '%'.mb_substr(trim($request->string('q')->toString()), 0, 100).'%';
            $query->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('email', 'like', $term));
        })->latest()->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403, 'You cannot change your own role.');
        $data = $request->validate(['role' => ['required', Rule::in(['student', 'admin'])]]);
        $user->update($data);

        return back()->with('status', 'User role updated.');
    }
}
