<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Конструктор')</title>
    @vite(['resources/css/app.css'])
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
</head>
<body>
<div class="app-shell">
    <header class="app-header">
        <div class="app-header__inner">
            <a href="{{ route('home') }}" class="app-brand">
                <span class="app-brand__mark"></span>
                <span class="app-brand__text">
                    <span class="app-brand__title">Конструктор</span>
                </span>
            </a>

            @auth
                <div class="app-search">
                    <form action="{{ route('files.search') }}" method="GET" class="app-search__form">
                        <input
                            type="text"
                            name="search"
                            class="app-search__field"
                            placeholder="Поиск по названию документа"
                            value="{{ request('search') }}"
                        >
                    </form>
                </div>
            @else
                <div></div>
            @endauth

            <div class="app-actions">
                @auth
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.users.index') }}" class="icon-link icon-link--admin" aria-label="Админ-панель"></a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="icon-link icon-link--account" aria-label="Профиль"></a>
                @else
                    <a href="{{ route('login') }}" class="btn">Войти</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="app-main">
        @if(session('success') || session('error') || $errors->any())
            <div class="alert-stack">
                @if(session('success'))
                    <div class="alert alert--success auto-hide">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert--error auto-hide">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert--error alert--errors auto-hide">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        @yield('content')
    </main>
</div>
<script>
    setTimeout(() => {
        document.querySelectorAll('.auto-hide').forEach(el => {
            el.style.transition = 'all 0.5s ease';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-10px)';

            setTimeout(() => {
                el.remove();
            }, 500);
        });
    }, 3000);
</script>
</body>
</html>
