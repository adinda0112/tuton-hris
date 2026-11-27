<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function required(Request $request): View|RedirectResponse
    {
        return $request->user()->must_change_password
            ? view('auth.password-required')
            : redirect()->route('profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $requiresChange = $request->user()->must_change_password;
        $data = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['bail', 'required', 'string', 'regex:/\A[^\x00]{1,72}\z/s', Password::defaults(), 'confirmed', ...($requiresChange ? ['different:current_password'] : [])],
        ], [
            'current_password.required' => 'Masukkan sandi saat ini.',
            'current_password.string' => 'Masukkan sandi saat ini.',
            'current_password.current_password' => 'Sandi saat ini tidak sesuai.',
            'password.required' => 'Masukkan sandi baru.',
            'password.string' => 'Masukkan sandi baru.',
            'password.regex' => 'Gunakan sandi tanpa karakter null dan dengan panjang maksimal 72 byte.',
            'password.min' => 'Sandi baru minimal :min karakter.',
            'password.confirmed' => 'Ulangan sandi baru tidak cocok.',
            'password.different' => 'Pilih sandi baru yang berbeda dari sandi sementara.',
        ]);

        $version = DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            if (! $user->canSignIn()
                || $user->session_version !== $request->session()->get('account_version', 0)
                || ! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Sesi atau sandi telah berubah.'])->errorBag('updatePassword');
            }

            $user->password = $data['password'];
            $user->must_change_password = false;
            $user->revokeSessions();
            $user->save();
            PasswordBroker::deleteToken($user);
            AuditLog::record($user, 'account.password_changed', $user);

            return $user->session_version;
        }, 3);

        $request->session()->regenerate();
        $request->session()->put('account_version', $version);

        return $requiresChange
            ? redirect()->route('dashboard')->with('status', 'Sandi berhasil diganti.')
            : back()->with('status', 'password-updated');
    }
}
