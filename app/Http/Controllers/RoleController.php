<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('recruiter.access.index');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        $user->syncRoles([$data['role']]);

        return redirect()->route('recruiter.access.index')
            ->with('success', "Role updated for {$user->name}.")
            ->with('_tab', 'roles');
    }
}
