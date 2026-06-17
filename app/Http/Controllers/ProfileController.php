<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * Показать профиль пользователя
     */
    public function edit()
    {
        return view('profile.edit');
    }

    /**
     * Обновление профиля больше не нужно (убираем метод update)
     */
}