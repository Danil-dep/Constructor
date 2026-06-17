@extends('layouts.app')

@section('title', 'Создать пользователя - Конструктор')

@section('content')
<div class="page-section">
    <div class="section-head">
        <div>
            <h1 class="section-title">Создать пользователя</h1>
            <p class="section-lead">
                Добавление нового пользователя в систему
            </p>
        </div>
    </div>

    <div class="card" style="max-width: 720px;">
        <form action="{{ route('admin.users.store') }}" method="POST" class="form-grid">
            @csrf

            <div class="field-group">
                <label for="name" class="field-label">
                    Имя пользователя
                </label>

                <input
                    type="text"
                    name="name"
                    id="name"
                    class="field"
                    value="{{ old('name') }}"
                    placeholder="Введите имя"
                    required
                >

                @error('name')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field-group">
                <label for="email" class="field-label">
                    Email
                </label>

                <input
                    type="email"
                    name="email"
                    id="email"
                    class="field"
                    value="{{ old('email') }}"
                    placeholder="example@mail.com"
                    required
                >

                @error('email')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field-group">
                <label for="password" class="field-label">
                    Пароль
                </label>

                <input
                    type="password"
                    name="password"
                    id="password"
                    class="field"
                    placeholder="Введите пароль"
                    required
                >

                @error('password')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field-group">
                <label for="password_confirmation" class="field-label">
                    Подтверждение пароля
                </label>

                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    class="field"
                    placeholder="Повторите пароль"
                    required
                >
            </div>

            <div class="field-group">
                <label for="role" class="field-label">
                    Роль пользователя
                </label>

                <select
                    name="role"
                    id="role"
                    class="select"
                    required
                >
                    <option value="user">Пользователь</option>
                    <option value="admin">Администратор</option>
                </select>

                @error('role')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="actions-row" style="margin-top: 10px;">
                <button type="submit" class="btn">
                    Создать пользователя
                </button>

                <a href="{{ route('admin.users.index') }}" class="btn-ghost">
                    Отмена
                </a>
            </div>
        </form>
    </div>
</div>
@endsection