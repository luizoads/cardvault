<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('passwords.email');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        Password::sendResetLink($request->only('email'));

        return back()->with(
            'status',
            'Se existir uma conta para este e-mail, enviaremos um link para redefinir sua senha.',
        );
    }

    public function edit(Request $request, string $token): View
    {
        return view('passwords.reset', [
            'email' => $request->query('email'),
            'token' => $token,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', PasswordRule::min(8), 'confirmed'],
        ]);

        $status = Password::reset(
            $validated,
            function (User $user, string $password): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->forceFill([
                        'password' => $password,
                        'remember_token' => Str::random(60),
                    ])->save();

                    DB::table(config('session.table'))
                        ->where('user_id', $user->getKey())
                        ->delete();

                    event(new PasswordReset($user));
                });
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Sua senha foi redefinida. Entre com a nova senha.');
        }

        return back()
            ->withErrors(['email' => 'Este link de redefinição é inválido ou expirou.'])
            ->withInput(['email' => $validated['email']]);
    }
}
