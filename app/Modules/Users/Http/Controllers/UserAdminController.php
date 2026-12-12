<?php

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserAdminController extends Controller
{
    public function index()
    {
        $users = User::orderBy('name')->paginate(15);

        return view('users::admin.index', compact('users'));
    }

    public function updateRole(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        $data = $request->validate([
            'role' => ['required', Rule::in(['customer', 'admin'])],
        ]);

        $user->forceFill(['role' => $data['role']])->save();

        return back()->with('status', "{$user->name} is now {$data['role']}.");
    }
}