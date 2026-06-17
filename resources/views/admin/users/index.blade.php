@extends('layouts.app')

@section('title', 'Управление пользователями - Конструктор')

@section('content')
<div>
    <h1>Управление пользователями</h1>
    
    <div>
        <a href="{{ route('admin.users.create') }}" class="btn" style="margin-bottom: 25px;">+ Добавить пользователя</a>
    </div>
    
    <div class="card">
        <table style="width: 100%;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Имя</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th>Дата регистрации</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>
                        @if($user->role == 'admin')
                            <span>Администратор</span>
                        @else
                            <span>Пользователь</span>
                        @endif
                    </td>
                    <td>{{ $user->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        <div class="table-actions">
                            <a href="{{ route('admin.users.edit', $user->id) }}" class="btn-secondary">
                                Редактировать
                            </a>

                            <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST">
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="btn-danger"
                                    onclick="return confirm('Вы уверены?')"
                                >
                                    Удалить
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-top: 20px;">
            <a href="{{ route('home') }}" class="breadcrumb-link">
                ← Вернуться
            </a>
        </div>
        
        {{ $users->links() }}
    </div>
</div>
@endsection