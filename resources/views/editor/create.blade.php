@extends('layouts.app')

@section('title', 'Создать документ - Конструктор')

@section('content')
<section class="page-section page-hero">
    <a href="{{ route('home') }}" class="breadcrumb-link">← Назад на главную</a>
    <h1 class="page-hero__title">Создание документов</h1>
    <p class="page-hero__text">Выберите готовый шаблон, отфильтруйте тип документа или создайте новый пустой вариант для дальнейшей настройки.</p>
</section>

@if(Auth::user()->isAdmin())
    <section class="page-section card">
        <div class="section-head">
            <div>
                <h2 class="section-title">Новый пустой шаблон</h2>
                <p class="section-lead">Базовая форма стала компактнее и не ломается на маленькой ширине.</p>
            </div>
        </div>

        <form action="{{ route('editor.storeEmpty') }}" method="POST" class="form-grid">
            @csrf
            <div class="field-group">
                <label class="field-label" for="template-name">Название шаблона</label>
                <input id="template-name" class="field" type="text" name="name" required placeholder="Например: Сертификат участника">
            </div>
            <div class="field-group">
                <label class="field-label" for="template-type">Тип шаблона</label>
                <select id="template-type" name="type" class="select" required>
                    <option value="diploma">Диплом</option>
                    <option value="certificate">Сертификат</option>
                    <option value="attestat">Аттестат</option>
                    <option value="other">Другой документ</option>
                </select>
            </div>
            <div class="actions-row">
                <button type="submit" class="btn">Создать шаблон</button>
            </div>
        </form>
    </section>
@endif

<section class="page-section">
    <div class="section-head">
        <div>
            <h2 class="section-title">Каталог шаблонов</h2>
            <p class="section-lead">Фильтрация и карточки теперь используют единый макет и не зависят от инлайновых размеров.</p>
        </div>
    </div>

    <div class="filter-row page-section" style="margin-top: 0; margin-bottom: 20px;">
        <button type="button" class="btn-secondary is-active" data-filter="all" onclick="filterTemplates('all', this)">Все</button>
        <button type="button" class="btn-secondary" data-filter="diploma" onclick="filterTemplates('diploma', this)">Дипломы</button>
        <button type="button" class="btn-secondary" data-filter="certificate" onclick="filterTemplates('certificate', this)">Сертификаты</button>
        <button type="button" class="btn-secondary" data-filter="attestat" onclick="filterTemplates('attestat', this)">Аттестаты</button>
    </div>

    @if($templates->isNotEmpty())
        <div class="template-grid">
            @foreach($templates as $template)
                <article class="template-card" data-type="{{ $template->type }}">
                    <div class="template-card__head">
                        <div>
                            <h3 class="template-card__title">{{ $template->name }}</h3>
                            <div class="meta-chips" style="margin-top: 12px;">
                                <span class="chip">
                                    @if($template->type == 'diploma') Диплом
                                    @elseif($template->type == 'certificate') Сертификат
                                    @elseif($template->type == 'attestat') Аттестат
                                    @elseif($template->type == 'spravka') Справка
                                    @else Другой документ
                                    @endif
                                </span>
                                @if($template->category)
                                    <span class="chip">{{ $template->category }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="template-card__footer">
                        <form action="{{ route('editor.storeFromTemplate') }}" method="POST" enctype="multipart/form-data" class="form-grid">
                            @csrf
                            <input type="hidden" name="template_id" value="{{ $template->id }}">

                            <div class="field-group">
                                <label class="field-label">Название нового документа</label>
                                <input class="field" type="text" name="name" required value="{{ $template->name }}" placeholder="Введите название">
                            </div>

                            <div class="field-group">
                                <label class="field-label">Excel или CSV с участниками</label>
                                <input class="file-input" type="file" name="participants_file" accept=".xlsx,.xls,.csv">
                                <div class="field-hint">Опционально: используйте столбцы <code>ФИО</code> и <code>Школа</code>. Для подстановки оставьте <code>[ФИО]</code>, <code>[ШКОЛА]</code>, <code>[ФИО1]</code>, <code>[ФИО2]</code>, <code>[ФИО3]</code>.</div>
                            </div>

                            <label class="checkbox-row">
                                <input type="checkbox" name="group_by_school" value="1">
                                <span>Создавать один файл на школу</span>
                            </label>

                            <div class="actions-row">
                                <button type="submit" class="btn">Использовать шаблон</button>
                            </div>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="empty-state">
            <h3 class="empty-state__title">Шаблоны не найдены</h3>
            <p class="empty-state__text">Создайте первый шаблон, и он сразу появится в каталоге.</p>
        </div>
    @endif
</section>

<script>
function filterTemplates(type, trigger) {
    const cards = document.querySelectorAll('.template-card');
    const buttons = document.querySelectorAll('[data-filter]');

    buttons.forEach(button => button.classList.remove('is-active'));
    if (trigger) {
        trigger.classList.add('is-active');
    }

    cards.forEach(card => {
        card.style.display = (type === 'all' || card.dataset.type === type) ? '' : 'none';
    });
}
</script>
@endsection
