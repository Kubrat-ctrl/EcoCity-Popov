<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;

class RegisterController extends Controller
{
    public function __construct(private AuthService $auth)
    {
    }

    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request)
    {
        $this->auth->register($request->validated());
        $request->session()->regenerate();

        return redirect()->intended('/teams')->with('success', 'Регистрация прошла успешно. Добро пожаловать в EcoCity!');
    }
}
