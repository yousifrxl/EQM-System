<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Lets every user change their own password (FR-05). */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'confirmed', 'different:current_password', UserRequest::passwordRule()],
        ]);

        $request->user()->update(['password_hash' => $data['new_password']]);
        $audit->record('user.password_changed', $request->user());
        $request->session()->regenerate();

        return redirect()->route('password.edit')->with('status', 'Your password has been changed.');
    }
}
