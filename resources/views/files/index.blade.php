@extends('layouts.app')

@section('title', 'Мои файлы - Конструктор')

@section('content')
@php
    $savedRecipientEmails = auth()->check()
        ? collect(auth()->user()->shared_recipient_emails ?? [])->filter()->values()
        : collect();
@endphp

<div>
    @auth
        <div class="home">
            <div class="button-block">
                <a href="{{ route('editor.create') }}"><button class="btn">Создать</button></a>
                <div style="display: flex; gap: 25px;">
                    <p style="margin: auto 0;">Сортировать по:
                        <select id="sorting" class="size-tool" onchange="applySorting(this.value)">
                            <option value="">дате ↑</option>
                            <option value="">дате ↓</option>
                            <option value="">алфавиту ↑</option>
                            <option value="">алфавиту ↓</option>
                            <option value="">размеру ↑</option>
                            <option value="">размеру ↓</option>
                            <option value="">типу ↑</option>
                            <option value="">типу ↓</option>
                        </select>
                    </p>
                    <p style="margin: auto 0;">Тип:
                        <select id="type" class="size-tool" onchange="applyType(this.value)">
                            <option value="">все</option>
                            <option value="">диплом</option>
                            <option value="">сертификат</option>
                            <option value="">аттестат</option>
                        </select>
                    </p>
                    <div class="button-tag filter-row page-section">
                        <button type="button" class="btn-ghost is-active" data-filter="all" onclick="filterTemplates('all', this)">Все</button>
                        <button type="button" class="btn-ghost" data-filter="favorites" onclick="filterTemplates('favorites', this)">Избранные</button>
                    </div>
                </div>
            </div>

            @if($files->count() > 0)
                <div class="bulk-action-bar">
                    <label class="checkbox-row bulk-action-bar__select">
                        <input type="checkbox" id="selectAllFiles">
                        <span>Выбрать все</span>
                    </label>
                    <span class="bulk-action-bar__count" id="selectedFilesCount">Выбрано: 0</span>
                    <div class="bulk-action-bar__buttons">
                        <button type="submit" class="btn-secondary" form="bulkDownloadForm" data-bulk-action disabled>Скачать ZIP</button>
                        <button type="button" class="btn" id="openBulkShareButton" data-bulk-action disabled>Отправить</button>
                        <button type="submit" class="btn-danger" form="bulkDeleteForm" data-bulk-action disabled>Удалить</button>
                    </div>
                </div>

                @error('files')
                    <div class="error-text" style="margin-bottom: 12px;">{{ $message }}</div>
                @enderror

                <form id="bulkDownloadForm" method="POST" action="{{ route('files.bulk-download') }}">
                    @csrf
                </form>

                <form id="bulkDeleteForm" method="POST" action="{{ route('files.bulk-destroy') }}">
                    @csrf
                    @method('DELETE')
                </form>

                <ul class="file-list">
                    @foreach($files as $file)
                        <li class="file-card">
                            <label class="file-card__select" title="Выбрать документ">
                                <input type="checkbox" class="bulk-file-checkbox" value="{{ $file->id }}" aria-label="Выбрать {{ $file->name }}">
                            </label>

                            <div class="file-card__main file">
                                <p class="file-card__title file-name">{{ $file->name }}</p>
                                <p class="chip file-type">Тип:
                                    @if($file->type == 'diploma') Диплом
                                    @elseif($file->type == 'certificate') Сертификат
                                    @elseif($file->type == 'attestat') Аттестат
                                    @else Другой документ
                                    @endif
                                </p>
                                <p class="chip file-date">Создан: {{ $file->created_at->format('d.m.Y H:i') }}</p>
                                <p class="chip file-size">Размер: {{ $file->size }}</p>
                            </div>

                            <div class="file-action">
                                <form action="{{ route('files.toggle-favorite', $file->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-ghost button-file favorite-toggle {{ $file->is_favorite ? 'is-active' : '' }}">
                                        {{ $file->is_favorite ? '★' : '☆' }}
                                    </button>
                                </form>
                                <a href="{{ route('files.show', $file->id) }}"><button class="btn-ghost button-file">Просмотр</button></a>
                                <a href="{{ route('editor.edit', $file->id) }}"><button class="btn-secondary button-file">Редактировать</button></a>
                                <button type="button" onclick="openModal({{ $file->id }})" class="btn button-file">Поделиться</button>
                                <form action="{{ route('files.destroy', $file->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger button-file" onclick="return confirm('Удалить документ?')">Удалить</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="pagination-wrap">
                    {{ $files->onEachSide(1)->links('pagination::bootstrap-4') }}
                </div>
            @else
                <p>Файлы отсутствуют.</p>
            @endif
        </div>
    @endauth
</div>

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
                    @if(!old('bulk_share'))
                        <div class="error-text">{{ $message }}</div>
                    @endif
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

<div id="bulkShareModal" class="modal" aria-hidden="true">
    <div class="modal-card">
        <h3 class="card-title">Отправить выбранные документы</h3>
        <p class="card-copy" style="margin-top: 12px;">Все выбранные документы будут прикреплены к одному письму в формате PDF.</p>

        <form id="bulkShareForm" method="POST" action="{{ route('files.bulk-share') }}" class="form-grid page-section">
            @csrf
            <input type="hidden" name="bulk_share" value="1">

            <div class="field-group">
                <label class="field-label" for="bulkRecipientEmail">Email получателя</label>
                <input
                    type="email"
                    id="bulkRecipientEmail"
                    name="recipient_email"
                    class="field"
                    value="{{ old('bulk_share') ? old('recipient_email') : '' }}"
                    list="savedRecipientEmails"
                    placeholder="example@mail.com"
                    required
                >
                @error('recipient_email')
                    @if(old('bulk_share'))
                        <div class="error-text">{{ $message }}</div>
                    @endif
                @enderror
            </div>

            <div class="actions-row">
                <button type="submit" class="btn">Отправить выбранные</button>
                <button type="button" class="btn-ghost" onclick="closeBulkShareModal()">Отмена</button>
            </div>
        </form>
    </div>
</div>

<script>
const currentFilesSort = @json($sort ?? 'date_desc');
const currentFilesType = @json($type ?? 'all');
const currentFavoriteFilter = @json($favorite ?? 'all');
const filesSortByIndex = ['date_asc', 'date_desc', 'name_asc', 'name_desc', 'size_asc', 'size_desc', 'type_asc', 'type_desc'];
const filesTypeByIndex = ['all', 'diploma', 'certificate', 'attestat'];

function updateFilesQueryParam(name, value) {
    const url = new URL(window.location.href);
    url.searchParams.set(name, value);
    window.location.href = url.toString();
}

function applySorting() {
    const select = document.getElementById('sorting');
    updateFilesQueryParam('sort', filesSortByIndex[select.selectedIndex] || 'date_desc');
}

function applyType() {
    const select = document.getElementById('type');
    updateFilesQueryParam('type', filesTypeByIndex[select.selectedIndex] || 'all');
}

function applyFavoriteFilter(value) {
    const url = new URL(window.location.href);

    if (value === '1') {
        url.searchParams.set('favorite', '1');
    } else {
        url.searchParams.delete('favorite');
    }

    window.location.href = url.toString();
}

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

function selectRecipientEmail(email) {
    const activeModal = document.querySelector('.modal.is-open');
    const input = activeModal?.querySelector('input[name="recipient_email"]') || document.getElementById('recipientEmail');

    if (input) {
        input.value = email;
        input.focus();
    }
}

function openBulkShareModal() {
    const modal = document.getElementById('bulkShareModal');
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.getElementById('bulkRecipientEmail').focus();
}

function closeBulkShareModal() {
    const modal = document.getElementById('bulkShareModal');
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
}

function getSelectedFileIds() {
    return Array.from(document.querySelectorAll('.bulk-file-checkbox:checked')).map(input => input.value);
}

function syncBulkForm(form) {
    form.querySelectorAll('input[name="file_ids[]"]').forEach(input => input.remove());

    getSelectedFileIds().forEach(fileId => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'file_ids[]';
        input.value = fileId;
        form.appendChild(input);
    });
}

function updateBulkControls() {
    const selectedIds = getSelectedFileIds();
    const selectedCount = selectedIds.length;
    const checkboxes = Array.from(document.querySelectorAll('.bulk-file-checkbox'));
    const selectAll = document.getElementById('selectAllFiles');
    const count = document.getElementById('selectedFilesCount');

    document.querySelectorAll('[data-bulk-action]').forEach(button => {
        button.disabled = selectedCount === 0;
    });

    if (count) {
        count.textContent = `Выбрано: ${selectedCount}`;
    }

    if (selectAll) {
        selectAll.checked = selectedCount > 0 && selectedCount === checkboxes.length;
        selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
    }

    checkboxes.forEach(checkbox => {
        checkbox.closest('.file-card')?.classList.toggle('is-selected', checkbox.checked);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('simpleModal');
    const bulkShareModal = document.getElementById('bulkShareModal');
    const selectAll = document.getElementById('selectAllFiles');
    const bulkDownloadForm = document.getElementById('bulkDownloadForm');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');
    const bulkShareForm = document.getElementById('bulkShareForm');
    const openBulkShareButton = document.getElementById('openBulkShareButton');
    const sortingSelect = document.getElementById('sorting');
    const typeSelect = document.getElementById('type');

    if (sortingSelect) {
        sortingSelect.selectedIndex = Math.max(0, filesSortByIndex.indexOf(currentFilesSort));
    }

    if (typeSelect) {
        typeSelect.selectedIndex = Math.max(0, filesTypeByIndex.indexOf(currentFilesType));
    }

    document.querySelectorAll('[data-filter]').forEach(button => {
        button.classList.toggle('is-active', button.dataset.filter === (currentFavoriteFilter === '1' ? 'favorites' : 'all'));
        button.addEventListener('click', function() {
            applyFavoriteFilter(button.dataset.filter === 'favorites' ? '1' : 'all');
        });
    });

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
    }

    if (bulkShareModal) {
        bulkShareModal.addEventListener('click', function(e) {
            if (e.target === bulkShareModal) {
                closeBulkShareModal();
            }
        });
    }

    document.querySelectorAll('.bulk-file-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', updateBulkControls);
    });

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            document.querySelectorAll('.bulk-file-checkbox').forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
            updateBulkControls();
        });
    }

    if (bulkDownloadForm) {
        bulkDownloadForm.addEventListener('submit', function(e) {
            if (getSelectedFileIds().length === 0) {
                e.preventDefault();
                return;
            }
            syncBulkForm(bulkDownloadForm);
        });
    }

    if (bulkDeleteForm) {
        bulkDeleteForm.addEventListener('submit', function(e) {
            if (getSelectedFileIds().length === 0 || !confirm('Удалить выбранные документы?')) {
                e.preventDefault();
                return;
            }
            syncBulkForm(bulkDeleteForm);
        });
    }

    if (bulkShareForm) {
        bulkShareForm.addEventListener('submit', function(e) {
            if (getSelectedFileIds().length === 0) {
                e.preventDefault();
                return;
            }
            syncBulkForm(bulkShareForm);
        });
    }

    if (openBulkShareButton) {
        openBulkShareButton.addEventListener('click', function() {
            if (getSelectedFileIds().length > 0) {
                openBulkShareModal();
            }
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (modal?.classList.contains('is-open')) {
                closeModal();
            }

            if (bulkShareModal?.classList.contains('is-open')) {
                closeBulkShareModal();
            }
        }
    });

    @if(old('shared_file_id'))
        openModal({{ (int) old('shared_file_id') }});
    @endif

    @if(old('bulk_share'))
        openBulkShareModal();
    @endif

    updateBulkControls();
});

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
