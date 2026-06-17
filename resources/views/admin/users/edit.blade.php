@extends('layouts.app')

@section('title', 'Редактировать пользователя - Конструктор')

@section('content')
<div class="page-section">
    <div class="section-head">
        <div>
            <h1 class="section-title">Редактирование пользователя</h1>
            <p class="section-lead">
                Изменение данных пользователя и прав доступа.
            </p>
        </div>

        <a href="{{ route('admin.users.index') }}" class="btn-ghost">
            ← Назад к списку
        </a>
    </div>

    <div class="card" style="max-width: 720px;">
        <form action="{{ route('admin.users.update', $user->id) }}" method="POST" class="form-grid">
            @csrf
            @method('PUT')

            <div class="field-group">
                <label for="name" class="field-label">Имя пользователя</label>

                <input
                    type="text"
                    name="name"
                    id="name"
                    class="field"
                    value="{{ old('name', $user->name) }}"
                    placeholder="Введите имя"
                    required
                >

                @error('name')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field-group">
                <label for="email" class="field-label">Email адрес</label>

                <input
                    type="email"
                    name="email"
                    id="email"
                    class="field"
                    value="{{ old('email', $user->email) }}"
                    placeholder="Введите email"
                    required
                >

                @error('email')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field-group">
                <label for="password" class="field-label">Новый пароль</label>

                <input
                    type="password"
                    name="password"
                    id="password"
                    class="field"
                    placeholder="Оставьте пустым, чтобы не менять пароль"
                >

                <span class="helper-text">
                    Если пароль менять не нужно — оставьте поле пустым.
                </span>

                @error('password')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field-group">
                <label for="password_confirmation" class="field-label">
                    Подтверждение нового пароля
                </label>

                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    class="field"
                    placeholder="Повторите новый пароль"
                >
            </div>

            <div class="field-group">
                <label for="role" class="field-label">Роль пользователя</label>

                <select
                    name="role"
                    id="role"
                    class="select"
                    required
                >
                    <option value="user" {{ $user->role == 'user' ? 'selected' : '' }}>
                        Пользователь
                    </option>

                    <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>
                        Администратор
                    </option>
                </select>

                @error('role')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="actions-row" style="margin-top: 10px;">
                <button type="submit" class="btn-secondary">
                    Сохранить изменения
                </button>

                <a href="{{ route('admin.users.index') }}" class="btn-ghost">
                    Отмена
                </a>
            </div>
        </form>
        <link rel="stylesheet" href="style.css">
    </div>
</div>
@endsection