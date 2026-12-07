<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        abort_unless(config('registration.council_code'), 404);

        return view('auth.register', [
            'instructorEnabled' => (bool) $this->instructorCode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $councilCode = config('registration.council_code');

        abort_unless($councilCode, 404);

        // Which codes exist for which role. Only these two roles can ever be created here.
        $codes = [
            User::ROLE_COUNCIL => $councilCode,
            User::ROLE_INSTRUCTOR => $this->instructorCode(),
        ];

        $role = (string) $request->input('role', User::ROLE_COUNCIL);
        $expected = $codes[$role] ?? null; // null = unknown role, or instructor signup disabled

        if (! $expected) {
            return back()
                ->withErrors(['role' => 'This account type is not available for registration.'])
                ->onlyInput('name', 'email', 'role');
        }

        // Check the code before anything else so outsiders can't probe which emails exist.
        if (! hash_equals((string) $expected, (string) $request->input('registration_code'))) {
            return back()
                ->withErrors(['registration_code' => 'Invalid registration code for the selected account type.'])
                ->onlyInput('name', 'email', 'role');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // hashed by the model cast
            'role' => $role,                 // council or instructor; proven by the matching code above
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    /**
     * The instructor code, or null when instructor signup is off. If both codes are the
     * same, instructor signup is switched off so one code never unlocks both roles.
     */
    private function instructorCode(): ?string
    {
        $code = config('registration.instructor_code');

        if (! $code || $code === config('registration.council_code')) {
            return null;
        }

        return (string) $code;
    }
}