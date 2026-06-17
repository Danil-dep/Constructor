@extends('layouts.app')

@section('title', 'Профиль - Конструктор')

@section('content')
<section class="page-section page-hero">
    <h1 class="page-hero__title">Ваш аккаунт и доступы</h1>
    <p class="page-hero__text">Здесь собрана основная информация о пользователе и быстрый выход из системы.</p>
</section>

<section class="page-section profile-grid">
    <article class="card">
        <h2 class="card-title">Информация</h2>
        <div class="form-grid" style="margin-top: 16px;">
            <div><strong>Имя:</strong> {{ Auth::user()->name }}</div>
            <div><strong>Email:</strong> {{ Auth::user()->email }}</div>
            <div><strong>Роль:</strong> {{ Auth::user()->isAdmin() ? 'Администратор' : 'Пользователь' }}</div>
            <div><strong>Дата регистрации:</strong> {{ Auth::user()->created_at->format('d.m.Y H:i') }}</div>
        </div>
    </article>

    <article class="card">
        <h2 class="card-title">Сессия</h2>
        <p class="card-copy" style="margin-top: 12px;">Если работа завершена, можно безопасно выйти из системы с текущего устройства.</p>
        <form method="POST" action="{{ route('logout') }}" class="page-section">
            @csrf
            <button type="submit" class="btn-danger">Выйти</button>
        </form>
    </article>
</section>
@endsection
