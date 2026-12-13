<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:100'],
                'username' => ['required', 'string', 'alpha_dash', 'max:30', Rule::unique('users', 'username')],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => ['required', 'string', Password::min(8), 'confirmed'],
            ],
            [
                'name.required' => 'Informe seu nome.',
                'name.string' => 'O nome informado é inválido.',
                'name.max' => 'O nome deve ter no máximo 100 caracteres.',
                'username.required' => 'Escolha um nome de usuário.',
                'username.string' => 'O nome de usuário informado é inválido.',
                'username.alpha_dash' => 'O nome de usuário deve conter apenas letras, números, hífens ou sublinhados.',
                'username.max' => 'O nome de usuário deve ter no máximo 30 caracteres.',
                'username.unique' => 'Este nome de usuário já está em uso.',
                'email.required' => 'Informe seu e-mail.',
                'email.string' => 'O e-mail informado é inválido.',
                'email.email' => 'Informe um endereço de e-mail válido.',
                'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
                'email.unique' => 'Este e-mail já está cadastrado.',
                'password.required' => 'Informe uma senha.',
                'password.string' => 'A senha informada é inválida.',
                'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
                'password.confirmed' => 'A confirmação da senha não corresponde.',
            ],
        );

        $initialBalance = (string) (
            Setting::query()
                ->where('name', 'wallet.initial_balance')
                ->value('value')
            ?? config('cardvault.wallet.initial_balance')
        );

        $user = DB::transaction(function () use ($validated, $initialBalance): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->profile()->create([]);

            /** @var Wallet $wallet */
            $wallet = $user->wallet()->create([
                'balance' => $initialBalance,
            ]);

            $wallet->transactions()->create([
                'type' => 'signup_bonus',
                'amount' => $initialBalance,
                'balance_before' => '0.00',
                'balance_after' => $initialBalance,
                'reference_type' => 'user',
                'reference_id' => $user->id,
                'description' => 'Saldo virtual inicial de cadastro.',
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
