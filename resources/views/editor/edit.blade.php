@extends('layouts.app')

@section('title', 'Конструктор - ' . $file->name)

@section('content')
@php($pageFormats = \App\Models\File::getPageFormatOptions())
<div class="editor-shell">
    <div class="editor-header">
        <div class="editor-header__top">
            <a href="{{ route('home') }}" class="breadcrumb-link">← Вернуться к документам</a>
            <div class="editor-header__actions">
                <button type="button" class="btn-secondary" onclick="saveDocument()">Сохранить</button>
                <button type="button" class="btn-ghost" onclick="openImportDialog()">Импорт</button>
                @if(Auth::user()->isAdmin())
                    <button type="button" class="btn" onclick="showTemplateModal()">Сохранить как шаблон</button>
                @endif
            </div>
        </div>

        <div class="editor-title-row">
            <input type="text" id="fileName" class="field editor-name" value="{{ $file->name }}" placeholder="Название документа">
            <div class="editor-meta">
                <span class="chip">{{ $file->type }}</span>
                <span class="chip">{{ $file->size }}</span>
                <span class="chip">Лист: <span id="currentPageFormatLabel">{{ $file->getPageFormatLabel() }}</span></span>
                <span class="chip">Размер: <span id="currentPageFormatSize">{{ $file->getPageFormatDimensionsLabel() }}</span></span>
                <span class="chip">Изменен: {{ $file->updated_at->format('d.m.Y H:i') }}</span>
            </div>
        </div>
    </div>

    <div class="toolbar">
        <button type="button" class="tool-btn" onclick="execCmd('bold')"><strong>B</strong></button>
        <button type="button" class="tool-btn" onclick="execCmd('italic')"><em>I</em></button>
        <button type="button" class="tool-btn" onclick="execCmd('underline')"><u>U</u></button>
        <button type="button" class="tool-btn" onclick="execCmd('insertUnorderedList')">• Список</button>
        <button type="button" class="tool-btn" onclick="execCmd('insertOrderedList')">1. Список</button>
        <button type="button" class="tool-btn" onclick="execCmd('justifyLeft')">Слева</button>
        <button type="button" class="tool-btn" onclick="execCmd('justifyCenter')">Центр</button>
        <button type="button" class="tool-btn" onclick="execCmd('justifyRight')">Справа</button>
        <button type="button" class="tool-btn" onclick="setBlock('H1')">H1</button>
        <button type="button" class="tool-btn" onclick="setBlock('H2')">H2</button>
        <button type="button" class="tool-btn" onclick="setBlock('P')">P</button>
        <input type="color" id="textColor" class="color-tool" title="Цвет текста" onchange="execCmd('foreColor', this.value)">
        <select id="fontSize" class="size-tool" onchange="applyFontSize(this.value)">
            <option value="">Размер</option>
            <option value="12">12px</option>
            <option value="14">14px</option>
            <option value="16">16px</option>
            <option value="20">20px</option>
            <option value="24">24px</option>
            <option value="32">32px</option>
        </select>
        <select id="pageFormat" class="size-tool" onchange="applyPageFormat(this.value, true)">
            @foreach($pageFormats as $key => $format)
                <option
                    value="{{ $key }}"
                    data-width-mm="{{ $format['width_mm'] }}"
                    data-height-mm="{{ $format['height_mm'] }}"
                    data-label="{{ $format['label'] }}"
                    @selected(\App\Models\File::normalizePageFormat($file->page_format) === $key)
                >
                    {{ $format['label'] }} ({{ $format['width_mm'] }}×{{ $format['height_mm'] }} мм)
                </option>
            @endforeach
        </select>
        <label class="page-background-control" title="Фон листа">
            <span>Фон</span>
            <input type="color" id="pageBackground" class="color-tool" value="{{ $file->getPageBackground() }}" onchange="applyPageBackground(this.value, true)">
            <button type="button" class="tool-btn" onclick="resetPageBackground()">Белый</button>
        </label>
        

        <div class="gradient-control page-background-control">
            <input type="color" id="gradColor1" class="color-tool" value="#ff0000">
            <input type="color" id="gradColor2" class="color-tool" value="#0000ff">

            <select id="gradDirection">
                <option value="to right">→</option>
                <option value="to bottom">↓</option>
                <option value="45deg">↘</option>
            </select>

            <button type="button" onclick="applyGradient()">Градиент</button>
        </div>

        <label class="page-background-control">
            <span>Картинка</span>
            <input type="file" id="bgImageInput" accept="image/*" onchange="uploadBackgroundImage(this)">
        </label>

        <button type="button" class="tool-btn" onclick="addTextElement()">
            + Текст
        </button>
    </div>
    
    <div class="editor-stage" style="position: relative;">
        <div
            id="editorContent"
            contenteditable="true"
            class="editor-content @if($file->type === 'certificate') editor-content--full-bleed @endif"
            style="position: relative; z-index: 1;"
        >{!! $file->content !!}</div>

        <div id="elementsLayer"
            style="position:absolute; top:0; left:0; width:100%; height:100%; z-index:2; pointer-events:none;">
        </div>

    </div>
</div>

@if(Auth::user()->isAdmin())
<div id="templateModal" class="modal" aria-hidden="true">
    <div class="modal-card">
        <h3 class="card-title">Сохранить как шаблон</h3>
        <form action="{{ route('editor.saveAsTemplate', $file->id) }}" method="POST" class="form-grid page-section">
            @csrf
            <div class="field-group">
                <label class="field-label">Название шаблона</label>
                <input class="field" type="text" name="template_name" required value="{{ $file->name }}">
            </div>
            <div class="field-group">
                <label class="field-label">Категория</label>
                <input class="field" type="text" name="category" placeholder="Например: участники">
            </div>
            <label class="checkbox-row">
                <input type="checkbox" name="is_public" value="1">
                <span>Сделать шаблон публичным</span>
            </label>
            <div class="actions-row">
                <button type="button" class="btn-ghost" onclick="hideTemplateModal()">Отмена</button>
                <button type="submit" class="btn">Сохранить</button>
            </div>
        </form>
    </div>
</div>
@endif

<div id="participantsModal" class="modal" aria-hidden="true">
    <div class="modal-card">
        <h3 class="card-title">Импорт участников</h3>

        <div class="form-grid page-section">
            <div class="field-group">
                <label class="field-label" for="participantsExcelInput">Excel или CSV файл</label>
                <input class="file-input" type="file" id="participantsExcelInput" accept=".xlsx,.xls,.csv">
                <button type="button" class="btn-secondary" onclick="loadParticipantsFromFile()">Загрузить список</button>
            </div>

            <div id="participantsHint" class="helper-text">Выберите файл со столбцами ФИО и Школа. В шаблоне используйте [ФИО], [ШКОЛА], а для нескольких учеников в одном файле: [ФИО1], [ФИО2], [ФИО3].</div>

            <div class="participants-toolbar">
                <label class="checkbox-row">
                    <input type="checkbox" id="participantsSelectAll">
                    <span>Выбрать всех</span>
                </label>
                <label class="checkbox-row">
                    <input type="checkbox" id="participantsGroupBySchool">
                    <span>Один файл на школу</span>
                </label>
                <div id="participantsCount" class="helper-text">Выбрано: 0</div>
            </div>

            <div id="participantsList" class="checkbox-list">
                <div class="checkbox-list__hint">Список участников пока пуст.</div>
            </div>

            <p class="helper-text">Документы по выбранным участникам будут созданы после нажатия кнопки «Сохранить».</p>

            <div class="actions-row">
                <button type="button" class="btn-ghost" onclick="hideImportModal()">Закрыть</button>
            </div>
        </div>
    </div>
</div>

<script>
let saveTimeout = null;
let participantsPool = [];
let selectedParticipants = new Set();
let currentBackground = `{!! $file->page_background !!}`;
const pageFormats = @json($pageFormats);
const defaultBackground = '{{ \App\Models\File::DEFAULT_PAGE_BACKGROUND }}';

document.addEventListener('DOMContentLoaded', () => {

    try {
        const saved = {!! json_encode($file->content) !!};

        const parsed = saved ? JSON.parse(saved) : null;

        if (parsed?.elements) {
            elements = parsed.elements;
        }

        if (parsed?.html) {
            document.getElementById('editorContent').innerHTML = parsed.html;
        }

    } catch (e) {
        console.log('load error', e);
    }

    renderElements();
});

function showNotification(message, type) {
    const node = document.createElement('div');
    node.className = 'notify ' + (type || 'success');
    node.textContent = message;
    document.body.appendChild(node);
    setTimeout(() => node.remove(), 3000);
}

function autoSave() {
    clearTimeout(saveTimeout);
    saveTimeout = setTimeout(() => saveDocument(false, true), 500);
}

function execCmd(command, value = null) {
    document.execCommand(command, false, value);
    autoSave();
}

function setBlock(tagName) {
    document.execCommand('formatBlock', false, tagName);
    autoSave();
}

function applyFontSize(size) {
    if (!size) return;
    document.execCommand('fontSize', false, 7);
    const editor = document.getElementById('editorContent');
    const fonts = editor.getElementsByTagName('font');
    if (fonts.length) {
        const last = fonts[fonts.length - 1];
        const span = document.createElement('span');
        span.style.fontSize = size + 'px';
        span.innerHTML = last.innerHTML;
        last.parentNode.replaceChild(span, last);
        autoSave();
    }
}

function formatMillimeters(value) {
    const number = Number(value);

    if (Number.isInteger(number)) {
        return String(number);
    }

    return String(number.toFixed(2)).replace(/\.?0+$/, '');
}

function applyPageFormat(formatKey, shouldAutoSave = false) {
    const fallbackKey = '{{ \App\Models\File::DEFAULT_PAGE_FORMAT }}';
    const format = pageFormats[formatKey] || pageFormats[fallbackKey];
    const editor = document.getElementById('editorContent');
    const label = document.getElementById('currentPageFormatLabel');
    const sizeLabel = document.getElementById('currentPageFormatSize');

    editor.style.setProperty('--page-width', format.width_mm + 'mm');
    editor.style.setProperty('--page-min-height', format.height_mm + 'mm');
    editor.style.setProperty('--page-ratio', format.width_mm + ' / ' + format.height_mm);

    if (label) {
        label.textContent = format.label;
    }

    if (sizeLabel) {
        sizeLabel.textContent = formatMillimeters(format.width_mm) + ' × ' + formatMillimeters(format.height_mm) + ' мм';
    }

    if (shouldAutoSave) {
        autoSave();
    }
}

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

async function saveDocument(createDocuments = true, silent = false) {

    const htmlContent = document.getElementById('editorContent').innerHTML;

    const data = {
        html: htmlContent,
        elements: elements,
        name: document.getElementById('fileName').value,
        page_format: document.getElementById('pageFormat').value,
        page_background: currentBackground
    };

    const res = await fetch('{{ route('editor.update', $file->id) }}', {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            content: JSON.stringify(data),
            name: data.name,
            page_format: data.page_format,
            page_background: data.page_background
        })
    });

    const json = await res.json();

    if (!json.success) {
        showNotification('Ошибка сохранения', 'error');
    } else {
        if (!silent) {
            showNotification('Документ сохранен', 'success');
        }
    }
}

function openImportDialog() {
    const modal = document.getElementById('participantsModal');
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    renderParticipantsList();
}

function hideImportModal() {
    const modal = document.getElementById('participantsModal');
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
}

async function loadParticipantsFromFile() {
    const input = document.getElementById('participantsExcelInput');
    const file = input.files && input.files[0];

    if (!file) {
        showNotification('Сначала выберите файл', 'error');
        return;
    }

    const formData = new FormData();
    formData.append('participants_file', file);

    try {
        const response = await fetch('{{ route('editor.previewParticipants', $file->id) }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Ошибка чтения файла');
        }

        participantsPool = data.participants || [];
        selectedParticipants = new Set(participantsPool.map((_, index) => index));
        document.getElementById('participantsHint').textContent = 'Загружено строк: ' + participantsPool.length;
        renderParticipantsList();
    } catch (error) {
        showNotification(error.message || 'Ошибка чтения файла', 'error');
    }
}

function renderParticipantsList() {
    const container = document.getElementById('participantsList');
    const selectAll = document.getElementById('participantsSelectAll');
    const counter = document.getElementById('participantsCount');

    if (!participantsPool.length) {
        container.innerHTML = '<div class="checkbox-list__hint">Список участников пока пуст.</div>';
        counter.textContent = 'Выбрано: 0';
        selectAll.checked = false;
        return;
    }

    const html = participantsPool.map((participant, idx) => {
        const checked = selectedParticipants.has(idx) ? 'checked' : '';
        const fio = participant && typeof participant === 'object' ? participant.fio : participant;
        const school = participant && typeof participant === 'object' ? participant.school : '';
        const schoolText = school ? ' — ' + escapeHtml(school) : '';

        return '<label class="participant-item">'
            + '<input type="checkbox" class="participant-checkbox" data-index="' + idx + '" ' + checked + '>'
            + '<span>' + (idx + 1) + '. ' + escapeHtml(fio) + schoolText + '</span>'
            + '</label>';
    }).join('');

    container.innerHTML = html;

    container.querySelectorAll('.participant-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            const idx = Number(this.dataset.index);
            if (this.checked) {
                selectedParticipants.add(idx);
            } else {
                selectedParticipants.delete(idx);
            }
            counter.textContent = 'Выбрано: ' + selectedParticipants.size;
            selectAll.checked = selectedParticipants.size === participantsPool.length;
        });
    });

    counter.textContent = 'Выбрано: ' + selectedParticipants.size;
    selectAll.checked = selectedParticipants.size === participantsPool.length;
}

function showTemplateModal() {
    const modal = document.getElementById('templateModal');
    if (modal) {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    }
}

function hideTemplateModal() {
    const modal = document.getElementById('templateModal');
    if (modal) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const editor = document.getElementById('editorContent');
    editor.addEventListener('input', autoSave);
    applyPageFormat(document.getElementById('pageFormat').value);

    const selectAll = document.getElementById('participantsSelectAll');
    selectAll.addEventListener('change', function () {
        if (this.checked) {
            selectedParticipants = new Set(participantsPool.map((_, index) => index));
        } else {
            selectedParticipants.clear();
        }
        renderParticipantsList();
    });

    ['participantsModal', 'templateModal'].forEach(id => {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }
        });
    });
});

function escapeHtml(value) {
    return String(value || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function applyGradient() {
    const c1 = document.getElementById('gradColor1').value;
    const c2 = document.getElementById('gradColor2').value;
    const dir = document.getElementById('gradDirection').value;

    const gradient = `linear-gradient(${dir}, ${c1}, ${c2})`;

    applyPageBackground(gradient, true);
}
async function uploadBackgroundImage(input) {
    const file = input.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('image', file);

    try {
        const res = await fetch('{{ route('editor.uploadBackground') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        });

        const data = await res.json();

        if (!res.ok) {
            throw new Error(data.message || 'Ошибка загрузки');
        }

        currentBackground = data.url;

        applyPageBackground(data.url, true);

    } catch (e) {
        alert(e.message);
    }
}

function normalizeImages(html) {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = html;

    wrapper.querySelectorAll('img').forEach(img => {
        let src = img.getAttribute('src');

        if (!src) return;

        if (src.startsWith('http')) return;

        if (src.startsWith('/storage')) {
            img.src = window.location.origin + src;
        }
    });

    return wrapper.innerHTML;
}

let elements = [];
let selectedId = null;
let drag = null;

function addTextElement() {
    const id = Date.now();

    elements.push({
        id,
        type: 'text',
        x: 100,
        y: 100,
        text: 'Текст'
    });

    renderElements();
    autoSave();
}

function renderElements() {
    const layer = document.getElementById('elementsLayer');
    layer.innerHTML = '';

    elements.forEach(el => {
        const div = document.createElement('div');

        div.className = 'draggable-text';
        div.style.position = 'absolute';
        div.style.left = el.x + 'px';
        div.style.top = el.y + 'px';
        div.style.pointerEvents = 'auto';

        div.textContent = el.text;

        div.contentEditable = true;

        div.onmousedown = (e) => startDrag(e, el.id);

        div.oninput = () => {
            el.text = div.textContent;
            autoSave();
        };

        layer.appendChild(div);
    });
}

function startDrag(e, id) {
    selectedId = id;

    const el = elements.find(x => x.id === id);

    drag = {
        offsetX: e.clientX - el.x,
        offsetY: e.clientY - el.y
    };
}

document.addEventListener('mousemove', (e) => {
    if (!drag || !selectedId) return;

    const el = elements.find(x => x.id === selectedId);
    if (!el) return;

    el.x = e.clientX - drag.offsetX;
    el.y = e.clientY - drag.offsetY;

    renderElements();
});

document.addEventListener('mouseup', () => {
    drag = null;
    selectedId = null;
    autoSave();
});
</script>
@endsection
