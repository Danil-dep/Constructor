<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Отправка файла</title>
</head>
<body>
    <h2>Вам отправлен файл</h2>
    <p>Пользователь {{ $sender->name }} отправил вам файл «{{ $file->name }}».</p>
    <p>PDF-файл приложен к этому письму.</p>
</body>
</html>
