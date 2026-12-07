<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Auth;

use Amplify\System\Backend\Http\Requests\ForceUpdatePasswordRequest;
use Amplify\System\Backend\Models\User;
use Backpack\CRUD\app\Library\Auth\RedirectsUsers;
use Illuminate\Routing\Controller;
use Prologue\Alerts\Facades\Alert;

class ForceUpdatePasswordController extends Controller
{
    use RedirectsUsers;

    public function edit(User $user)
    {
        if ($user->id != backpack_user()->id) {
            auth(backpack_guard_name())->logout();

            return redirect()->intended('/');
        }

        return view(backpack_view('base.password_update'), ['user' => backpack_user()]);
    }

    public function update(User $user, ForceUpdatePasswordRequest $request)
    {
        $this->ensureOwnAccount($user);

        $password = $request->string('password')->toString();

        if (! $user->update([
            'password' => \Hash::make($password),
            'password_reset_required' => false,
        ])) {
            return redirect('admin/dashboard');
        }

        $user->refresh();

        $guard = auth(backpack_guard_name());
        $guard->setUser($user);
        $guard->logoutOtherDevices($password);

        $passwordHash = $user->getAuthPassword();
        $request->session()->put([
            'password_hash_'.backpack_guard_name() => $passwordHash,
            'password_hash_'.config('auth.defaults.guard') => $passwordHash,
        ]);
        $request->session()->regenerate();

        Alert::success('Password Update successful.');

        return redirect()->intended($this->redirectPath());
    }

    private function ensureOwnAccount(User $user): void
    {
        $currentUser = backpack_user();

        if (! $currentUser || (int) $user->id !== (int) $currentUser->id) {
            abort(403);
        }
    }

    public function redirectTo()
    {
        return backpack_url();
    }
}
