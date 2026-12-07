<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Student Council only: see every Student Council and Instructor account, switch an account
 * on or off, and give an Instructor a new temporary password.
 */
class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $status = $request->query('status');

        // Only accept known values; anything else is ignored.
        $role = in_array($role, [User::ROLE_COUNCIL, User::ROLE_INSTRUCTOR], true) ? $role : null;
        $status = in_array($status, ['active', 'inactive'], true) ? $status : null;

        $users = User::query()
            ->withCount(['submittedReports', 'reviewedReports'])
            ->when($search !== '', function ($query) use ($search) {
                // Escape LIKE wildcards so what is typed is matched literally.
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

                $query->where(function ($q) use ($like) {
                    $q->where('name', 'ilike', $like)
                        ->orWhere('email', 'ilike', $like)
                        ->orWhere('student_number', 'ilike', $like);
                });
            })
            ->when($role, fn ($query, $value) => $query->where('role', $value))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByRaw("case when role = 'council' then 0 else 1 end")
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        // Real totals for the summary line (one query).
        $totals = User::query()
            ->selectRaw("
                count(*) as total,
                count(*) filter (where role = 'council') as council,
                count(*) filter (where role = 'instructor') as instructors,
                count(*) filter (where not is_active) as inactive
            ")
            ->first();

        return view('users.index', compact('users', 'totals', 'search', 'role', 'status'));
    }

    /** Deactivate or re-activate an account. Nobody can switch off their own account. */
    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->is_active) {
            // Deactivate, and sign the person out of every device right now.
            $user->forceFill([
                'is_active' => false,
                'remember_token' => Str::random(60),
            ])->save();

            $this->endAllSessions($user);

            return back()->with('success', "{$user->name} was deactivated and signed out. Their reports are kept.");
        }

        $user->forceFill(['is_active' => true])->save();

        return back()->with('success', "{$user->name} was activated and can log in again.");
    }

    /**
     * Give an INSTRUCTOR a new random temporary password, shown once on the next page.
     * Student Council passwords are not reset here: each member changes their own in My Profile,
     * so one council member can never take over another's account.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Use My Profile to change your own password.');
        }

        if (! $user->isInstructor()) {
            return back()->with('error', 'Student Council passwords can only be changed by the owner in My Profile.');
        }

        $temporary = $this->temporaryPassword();

        $user->forceFill([
            'password' => $temporary,               // hashed by the model cast
            'remember_token' => Str::random(60),    // "remember me" cookies stop working
        ])->save();

        $this->endAllSessions($user);               // old logins stop working

        return back()
            ->with('success', "A new temporary password was created for {$user->name}.")
            ->with('credentials', [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $temporary,
            ]);
    }

    /** Log the user out everywhere (works with SESSION_DRIVER=database, which this project uses). */
    private function endAllSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }

    /**
     * 12 characters, easy to read out loud (no 0/O, 1/l/I), always with letters and numbers
     * so it passes the password rules. Uses random_int (cryptographically secure).
     */
    private function temporaryPassword(): string
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';

        $chars = [];
        for ($i = 0; $i < 9; $i++) {
            $chars[] = $letters[random_int(0, strlen($letters) - 1)];
        }
        for ($i = 0; $i < 3; $i++) {
            $chars[] = $digits[random_int(0, strlen($digits) - 1)];
        }

        // Fisher-Yates shuffle with a secure random source.
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}