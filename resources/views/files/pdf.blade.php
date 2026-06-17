<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>{{ $file->name }}</title>

    <style>
        @page {
            margin: 0;
        }

        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #111;
            font-size: 12pt;
            line-height: 1.4;

            /* ФОН */
            background-image: url('{{ asset($file->page_background) }}');
            background-size: cover;
            background-repeat: no-repeat;
            background-position: center;
        }

        body, body * {
            font-family: DejaVu Sans, sans-serif !important;
            box-sizing: border-box;
        }

        .document-root {
            position: relative;
            z-index: 2;
            width: 100%;
            min-height: 100%;
            padding: 24px;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 16px;
        }

        img {
            max-width: 100%;
            height: auto;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }
    </style>
</head>

<body>

    <div class="document-root">
        {!! $file->content !!}
    </div>

</body>
</html>