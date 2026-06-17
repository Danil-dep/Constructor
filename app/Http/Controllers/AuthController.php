<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Показать форму входа
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Обработка входа
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();
            return redirect()->route('home')->with('success', 'Вы успешно вошли!');
        }

        return back()->withErrors([
            'email' => 'Неверные учетные данные.',
        ]);
    }

    /**
     * Показать форму регистрации (ТОЛЬКО для админов)
     */
    public function showRegister()
    {
        // Проверяем, является ли текущий пользователь администратором
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Только администраторы могут регистрировать пользователей');
        }
        
        return view('auth.register');
    }

    /**
     * Обработка регистрации (ТОЛЬКО для админов)
     */
    public function register(Request $request)
    {
        // Проверяем, является ли текущий пользователь администратором
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Только администраторы могут регистрировать пользователей');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Пользователь создан!');
    }

    /**
     * Выход из системы
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Вы вышли из системы.');
    }
}