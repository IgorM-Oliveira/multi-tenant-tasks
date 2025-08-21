<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\LoginRequest;
use Tymon\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $company = $request->company();
        if (!$company) {
            return response()->json(['message' => 'Empresa não encontrada.'], 422);
        }

        /** @var User $user */
        $user = User::create([
            'name'       => (string) $request->input('name'),
            'email'      => (string) $request->input('email'),
            'password'   => Hash::make((string) $request->input('password')),
            'company_id' => $company->id,
        ]);

        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');

        $token = $guard->login($user);

        // $user é certamente App\Models\User aqui
        $user->load('company');

        return $this->respondWithToken($token, $user);
    }

    public function login(LoginRequest $request)
    {
        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');

        $credentials = $request->only('email', 'password');

        if (!$token = $guard->attempt($credentials)) {
            return response()->json(['message' => 'Credenciais inválidas.'], 401);
        }

        $user = $this->authedUser(); // -> User|null
        if ($user) {
            $user->load('company');
        }

        return $this->respondWithToken($token, $user);
    }

    public function logout()
    {
        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');
        $guard->logout();

        return response()->json(['message' => 'Logout efetuado com sucesso.']);
    }

    public function refresh()
    {
        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');

        $token = $guard->refresh();

        $user = $this->authedUser(); // -> User|null
        if ($user) {
            $user->load('company');
        }

        return $this->respondWithToken($token, $user);
    }

    public function me()
    {
        $user = $this->authedUser(); // -> User|null
        if ($user) {
            $user->load('company');
        }
        return response()->json($user);
    }

    protected function respondWithToken(string $token, $user)
    {
        $expiresIn = (int) config('jwt.ttl', 60) * 60; // segundos

        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => $expiresIn,
            'user'         => $user,
        ]);
    }

    /**
     * Retorna o usuário autenticado já tipado para o Intelephense.
     * @return \App\Models\User|null
     */
    protected function authedUser(): ?User
    {
        $u = Auth::guard('api')->user();
        return $u instanceof User ? $u : null;
    }
}
