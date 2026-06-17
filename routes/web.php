<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\FileController;
use Illuminate\Support\Facades\Route;

// Главная страница
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [HomeController::class, 'search'])->name('files.search');

// Аутентификация (только вход)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Выход
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Защищенные маршруты для всех авторизованных
Route::middleware('auth')->group(function () {
    // Профиль (только просмотр)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Убираем маршрут обновления профиля
    
    // Файлы
    Route::get('/files', [FileController::class, 'index'])->name('files.index');
    Route::post('/files/bulk/download', [FileController::class, 'bulkDownload'])->name('files.bulk-download');
    Route::post('/files/bulk/share', [FileController::class, 'bulkShare'])->name('files.bulk-share');
    Route::delete('/files/bulk', [FileController::class, 'bulkDestroy'])->name('files.bulk-destroy');
    Route::patch('/files/{file}/favorite', [FileController::class, 'toggleFavorite'])->name('files.toggle-favorite');
    Route::get('/files/{id}', [FileController::class, 'show'])->name('files.show');
    Route::delete('/files/{id}', [FileController::class, 'destroy'])->name('files.destroy');
    
    // Редактор
    Route::get('/editor/create', [EditorController::class, 'create'])->name('editor.create');
    Route::post('/editor/create-from-template', [EditorController::class, 'storeFromTemplate'])->name('editor.storeFromTemplate');
    Route::post('/editor/create-empty', [EditorController::class, 'storeEmpty'])->name('editor.storeEmpty');
    Route::get('/editor/{id}/edit', [EditorController::class, 'edit'])->name('editor.edit');
    Route::put('/editor/{id}', [EditorController::class, 'update'])->name('editor.update');
    Route::post('/editor/{id}/import-participants', [EditorController::class, 'importParticipants'])->name('editor.importParticipants');
    Route::post('/editor/{id}/participants/preview', [EditorController::class, 'previewParticipants'])->name('editor.previewParticipants');
    Route::post('/editor/{id}/participants/import-selected', [EditorController::class, 'importSelectedParticipants'])->name('editor.importSelectedParticipants');
    Route::post('/editor/{id}/save-as-template', [EditorController::class, 'saveAsTemplate'])->name('editor.saveAsTemplate');
});

// Админ маршруты
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Управление пользователями
    Route::resource('users', UserController::class);
});

Route::post('/files/{file}/share', [App\Http\Controllers\FileController::class, 'share'])
    ->name('files.share')
    ->middleware('auth');

Route::get('/files/{file}/download', [FileController::class, 'download'])
    ->name('files.download')
    ->middleware('auth');

Route::delete('/shared-emails', [FileController::class, 'clearSavedEmails'])
    ->name('shared-emails.clear')
    ->middleware('auth');

Route::post('/upload-bg', [EditorController::class, 'uploadBackground'])
    ->name('editor.uploadBackground');
