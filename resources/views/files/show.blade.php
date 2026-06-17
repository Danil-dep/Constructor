@extends('layouts.app')

@section('title', $file->name . ' - Конструктор')

@section('content')
@php($pageFormats = \App\Models\File::getPageFormatOptions())
<section class="page-section page-hero">
    <a href="{{ route('home') }}" class="breadcrumb-link">← Назад к документам</a>
    <h1 class="page-hero__title">{{ $file->name }}</h1>
    <p class="page-hero__text">Просмотр содержимого документа и его основных параметров перед редактированием или удалением.</p>
</section>

<section class="page-section document-layout">
    <article class="document-card">
        <h2 class="card-title">Содержимое</h2>
        <div class="document-preview-stage" style="margin-top: 18px;">
            <div
                id="editorContent"
                class="document-content document-preview-sheet"
                style="--page-width: {{ $file->getPageFormatConfig()['width_mm'] }}mm; --page-min-height: {{ $file->getPageFormatConfig()['height_mm'] }}mm; --page-ratio: {{ $file->getPageFormatConfig()['width_mm'] }} / {{ $file->getPageFormatConfig()['height_mm'] }}; --page-background: {{ $file->getPageBackground() }}; padding-top: 0px; font-size: 19px;"
            >
                {!! $file->content !!}
            </div>
        </div>
    </article>

    <aside class="card">
        <h2 class="card-title">Сведения</h2>
        <div class="form-grid" style="margin-top: 16px;">
            <div><strong>Тип:</strong> 
                @if($file->type == 'diploma') Диплом
                @elseif($file->type == 'certificate') Сертификат
                @elseif($file->type == 'attestat') Аттестат
                @elseif($file->type == 'spravka') Справка
                @else Другой документ
                @endif
            </div>
            <div><strong>Размер:</strong> {{ $file->size }}</div>
            <div><strong>Формат листа:</strong> {{ $file->getPageFormatLabel() }}</div>
            <div><strong>Размер листа:</strong> {{ $file->getPageFormatDimensionsLabel() }}</div>
            <div><strong>Создан:</strong> {{ $file->created_at->format('d.m.Y H:i') }}</div>
            <div><strong>Обновлен:</strong> {{ $file->updated_at->format('d.m.Y H:i') }}</div>
        </div>

        <div class="page-section actions-row">
            <a href="{{ route('editor.edit', $file->id) }}" class="btn">Редактировать</a>
            <form action="{{ route('files.destroy', $file->id) }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger" onclick="return confirm('Вы уверены, что хотите удалить документ?')">Удалить</button>
            </form>
        </div>
    </aside>
</section>
<script>
let currentBackground = `{!! $file->page_background !!}`;
const defaultBackground = '{{ \App\Models\File::DEFAULT_PAGE_BACKGROUND }}';

document.addEventListener('DOMContentLoaded', function () {
    const bg = {!! json_encode($file->page_background) !!};
    applyPageBackground(bg);
});

function applyPageBackground(value, shouldAutoSave = false) {
    const editor = document.getElementById('editorContent');

    currentBackground = value;

    if (value.startsWith('linear-gradient') || value.startsWith('#')) {
        editor.style.background = value;
    }
    else {
        editor.style.backgroundImage = `url(${value})`;
        editor.style.backgroundSize = '100% 100%';
        editor.style.backgroundRepeat = 'no-repeat';
        editor.style.backgroundPosition = 'center';

        editor.style.backgroundColor = 'transparent';
    }

    if (shouldAutoSave) autoSave();
}

function resetPageBackground() {
    const input = document.getElementById('pageBackground');
    input.value = defaultBackground;
    applyPageBackground(defaultBackground, true);
}

function applyGradient() {
    const c1 = document.getElementById('gradColor1').value;
    const c2 = document.getElementById('gradColor2').value;
    const dir = document.getElementById('gradDirection').value;

    const gradient = `linear-gradient(${dir}, ${c1}, ${c2})`;

    applyPageBackground(gradient, true);
}
</script>
@endsection
