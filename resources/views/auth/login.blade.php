@extends('layouts.app')

@section('title', 'Вход - Конструктор')

@section('content')
<div class="auth-layout">
    <span class="login-orb login-orb--one"></span>
    <span class="login-orb login-orb--two"></span>
    <span class="login-orb login-orb--three"></span>

    <section class="auth-card">
        <h1 class="auth-card__title">Войти в рабочее пространство</h1>
        <p class="auth-card__copy">Используйте свою учетную запись, чтобы продолжить работу.</p>

        <form action="{{ route('login') }}" method="POST" class="form-grid page-section">
            @csrf

            <div class="field-group">
                <label class="field-label" for="email">Email</label>
                <input class="field" type="email" name="email" id="email" value="{{ old('email') }}" placeholder="example@mail.com" required>
                @error('email')
                    <div class="error-text">{{ $message }}</div>
                @enderror
            </div>

            <div class="field-group">
                <label class="field-label" for="password">Пароль</label>
                <input class="field" type="password" name="password" id="password" placeholder="Введите пароль" required>
                @error('password')
                    <div class="error-text">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn">Войти</button>
        </form>
    </section>
</div>
@endsection
