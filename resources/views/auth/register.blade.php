@extends('layouts.app')

@section('title', 'Регистрация - Конструктор')

@section('content')
<div>
    <h1>Регистрация</h1>
    
    <form action="{{ route('register') }}" method="POST">
        @csrf
        
        <div>
            <label for="name">Имя:</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required>
            @error('name')
                <span>{{ $message }}</span>
            @enderror
        </div>
        
        <div>
            <label for="email">Email:</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required>
            @error('email')
                <span>{{ $message }}</span>
            @enderror
        </div>
        
        <div>
            <label for="password">Пароль:</label>
            <input type="password" name="password" id="password" required>
            @error('password')
                <span>{{ $message }}</span>
            @enderror
        </div>
        
        <div>
            <label for="password_confirmation">Подтвердите пароль:</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required>
        </div>
        
        <button type="submit">Зарегистрироваться</button>
    </form>
    
    <p>Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a></p>
</div>
@endsection