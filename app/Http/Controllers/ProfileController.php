<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user()->loadMissing('employee.position.department'),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->canSignIn() && ! $user->must_change_password
                && $user->session_version === $request->session()->get('account_version', 0), 403);

            $user->fill($request->validated());

            if ($user->isDirty('email')) {
                Password::deleteToken(new User(['email' => $user->getOriginal('email')]));
                $user->email_verified_at = null;
            }

            $user->save();

            if ($user->wasChanged(['name', 'email'])) {
                AuditLog::record($user, 'account.details_updated', $user);
            }
        }, 3);

        return redirect()->route('profile.edit')->with('status', 'profile-updated');
    }
}
