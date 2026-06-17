<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Документы</title>
</head>
<body>
    <p>Пользователь {{ $sender->name }} отправил вам документы.</p>
    <ul>
        @foreach($files as $file)
            <li>{{ $file->name }}</li>
        @endforeach
    </ul>
    <p>PDF-файлы прикреплены к письму.</p>
</body>
</html>
