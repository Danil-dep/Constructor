<?php

namespace App\Http\Controllers;

use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /**
     * Показать главную страницу
     */
    public function index(Request $request)
    {
        // Если пользователь авторизован, показываем его файлы
        if (Auth::check()) {
            $files = File::where('user_id', Auth::id())->latest()->limit(10)->get();
        } else {
            $files = collect(); // Пустая коллекция для гостей
        }
        
        return view('home', compact('files'));
    }

    /**
     * Поиск файлов
     */
    public function search(Request $request)
    {
        $search = $request->input('search');
        
        $query = File::where('user_id', Auth::id());
        
        if ($search) {
            $query->where('name', 'LIKE', "%{$search}%");
        }
        
        $files = $query->latest()->get();
        
        return view('files.index', compact('files'));
    }
}