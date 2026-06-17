@extends('layouts.app')

@section('title', 'Главная - Конструктор')

@section('content')
@php
    $savedRecipientEmails = auth()->check()
        ? collect(auth()->user()->shared_recipient_emails ?? [])->filter()->values()
        : collect();
@endphp

@auth
    <section class="page-section page-hero">
        <h1 class="page-hero__title">Документы под рукой и без визуального хаоса</h1>
        <p class="page-hero__text">Создавайте новые файлы, быстро возвращайтесь к существующим и отправляйте готовые PDF без перегруженного интерфейса.</p>
        <div class="hero-actions">
            <a href="{{ route('editor.create') }}" class="btn">Создать документ</a>
            <a href="{{ route('files.index') }}" class="btn-secondary">Все мои файлы</a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-card__label">Всего файлов</span>
                <span class="stat-card__value">{{ $files->count() }}</span>
            </div>
            <div class="stat-card">
                <span class="stat-card__label">Получателей</span>
                <span class="stat-card__value">{{ $savedRecipientEmails->count() }}</span>
            </div>
            <div class="stat-card">
                <span class="stat-card__label">Последнее обновление</span>
                <span class="stat-card__value">{{ optional($files->first()?->updated_at)->format('d.m') ?? '—' }}</span>
            </div>
        </div>
    </section>

    <section class="page-section">
        <div class="section-head">
            <div>
                <h2 class="section-title">Последние документы</h2>
            </div>
        </div>

        @if($files->count() > 0)
            <div class="file-list">
                @foreach($files as $file)
                    <article class="file-card">
                        <div class="file-card__main">
                            <h3 class="file-card__title">{{ $file->name }}</h3>
                            <div class="file-card__meta">
                                <span class="chip">
                                    @if($file->type == 'diploma') Диплом
                                    @elseif($file->type == 'certificate') Сертификат
                                    @elseif($file->type == 'attestat') Аттестат
                                    @elseif($file->type == 'spravka') Справка
                                    @else Другой документ
                                    @endif
                                </span>
                                <span class="chip">Создан: {{ $file->created_at->format('d.m.Y H:i') }}</span>
                                <span class="chip">Размер: {{ $file->size }}</span>
                            </div>
                        </div>

                        <div class="file-actions" style="padding-top: 2%;">
                            <a href="{{ route('files.show', $file->id) }}" class="btn-ghost" style="max-height: 50px;">Просмотр</a>
                            <a href="{{ route('editor.edit', $file->id) }}" class="btn-secondary" style="max-height: 50px;">Редактировать</a>
                            <button type="button" class="btn" onclick="openModal({{ $file->id }})" style="max-height: 50px;">Поделиться</button>
                            <form action="{{ route('files.destroy', $file->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger" onclick="return confirm('Удалить документ?')">Удалить</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty-state">
                <h3 class="empty-state__title">Документов пока нет</h3>
                <p class="empty-state__text">Создайте первый шаблон или документ, и он сразу появится в этом списке.</p>
                <div class="hero-actions" style="justify-content: center;">
                    <a href="{{ route('editor.create') }}" class="btn">Создать первый документ</a>
                </div>
            </div>
        @endif
    </section>
@else
    <section class="page-section page-hero">
        <h1 class="page-hero__title">Всё для работы с документами в одном месте</h1>
        <p class="page-hero__text">Просто, аккуратно и под контролем</p>
        <div class="hero-actions">
            <a class="btn" href="{{ route('login') }}">Войти в систему</a>
        </div>
    </section>
@endauth

<div id="simpleModal" class="modal" aria-hidden="true">
    <div class="modal-card">
        <h3 class="card-title">Поделиться документом</h3>
        <p class="card-copy" style="margin-top: 12px;">Отправьте PDF на email или скачайте готовый файл локально.</p>

        <div class="hero-actions" style="margin-top: 18px;">
            <a href="#" id="downloadLink" class="btn-secondary">Сохранить как PDF</a>
        </div>

        <form id="shareForm" method="POST" action="" class="form-grid page-section">
            @csrf
            <input type="hidden" name="shared_file_id" id="sharedFileId" value="{{ old('shared_file_id') }}">

            <div class="field-group">
                <label class="field-label" for="recipientEmail">Email получателя</label>
                <input
                    type="email"
                    id="recipientEmail"
                    name="recipient_email"
                    class="field"
                    value="{{ old('recipient_email') }}"
                    list="savedRecipientEmails"
                    placeholder="example@mail.com"
                    required
                >
                @error('recipient_email')
                    <div class="error-text">{{ $message }}</div>
                @enderror
                <datalist id="savedRecipientEmails">
                    @foreach($savedRecipientEmails as $savedRecipientEmail)
                        <option value="{{ $savedRecipientEmail }}"></option>
                    @endforeach
                </datalist>
            </div>

            <div class="actions-row">
                <button type="submit" class="btn">Отправить на почту</button>
                <button type="button" class="btn-ghost" onclick="closeModal()">Отмена</button>
            </div>
        </form>

        @if($savedRecipientEmails->isNotEmpty())
            <div class="page-section">
                <h4 class="card-title" style="font-size: 1.1rem;">Сохраненные получатели</h4>
                <form method="POST" action="{{ route('shared-emails.clear') }}" class="form-grid" style="margin-top: 14px;">
                    @csrf
                    @method('DELETE')

                    <div class="checkbox-list saved-emails-list">
                        @foreach($savedRecipientEmails as $savedRecipientEmail)
                            <div class="saved-email-item">
                                <button
                                    type="button"
                                    class="saved-email-btn"
                                    onclick="selectRecipientEmail('{{ $savedRecipientEmail }}')"
                                >
                                    {{ $savedRecipientEmail }}
                                </button>

                                <label class="checkbox-row">
                                    <input type="checkbox" name="emails[]" value="{{ $savedRecipientEmail }}">
                                    <span>Удалить</span>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="btn-danger">Очистить выбранные</button>
                </form>
            </div>
        @endif
    </div>
</div>

<script>
function openModal(fileId) {
    const modal = document.getElementById('simpleModal');
    document.getElementById('downloadLink').href = `/files/${fileId}/download`;
    document.getElementById('shareForm').action = `/files/${fileId}/share`;
    document.getElementById('sharedFileId').value = fileId;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
}

function closeModal() {
    const modal = document.getElementById('simpleModal');
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
}

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('simpleModal');

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    @if(old('shared_file_id'))
        openModal({{ (int) old('shared_file_id') }});
    @endif
});
function selectRecipientEmail(email) {
    const input = document.getElementById('recipientEmail');

    input.value = email;
    input.focus();
}
</script>
@endsection
