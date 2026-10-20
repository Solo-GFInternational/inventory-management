<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.login', [
            'organizationName' => Setting::get('organization_name'),
            'scannedCode' => $request->session()->get('scanned_code'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'active_yn' => true], $request->boolean('remember'))) {
            AuditLog::record('auth.failed', "Failed sign-in attempt for {$credentials['email']}");

            throw ValidationException::withMessages([
                'email' => 'Those credentials do not match an active account.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget('scanned_code');

        $user = $request->user();
        $user->updateQuietly(['last_login_at' => now()]);
        AuditLog::record('auth.login', "{$user->name} signed in", $user);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        AuditLog::record('auth.logout', "{$user->name} signed out", $user);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
