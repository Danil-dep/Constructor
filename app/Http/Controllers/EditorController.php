<?php

namespace App\Http\Controllers;

use App\Models\File;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class EditorController extends Controller
{
    /**
     * Показать страницу выбора шаблона.
     */
    public function create()
    {
        $templates = Template::where('is_public', true)
            ->orWhere('user_id', Auth::id())
            ->latest()
            ->get();

        return view('editor.create', compact('templates'));
    }

    /**
     * Создать файл из шаблона.
     * Если передан Excel/CSV, создаёт документы для каждого ФИО.
     */
    public function storeFromTemplate(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:templates,id',
            'name' => 'required|string|max:255',
            'participants_file' => 'nullable|file|mimes:xlsx,xls,csv,txt',
            'group_by_school' => 'nullable|boolean',
        ]);

        $template = Template::findOrFail($request->template_id);

        if (!$template->is_public && $template->user_id !== Auth::id()) {
            abort(403, 'Доступ к шаблону запрещен');
        }

        if ($request->hasFile('participants_file')) {
            $participants = $this->extractParticipantsFromExcel($request->file('participants_file'));

            if (count($participants) === 0) {
                return back()
                    ->withErrors([
                        'participants_file' => 'Не удалось найти ФИО в файле. Используйте первую колонку или заголовок "ФИО".',
                    ])
                    ->withInput();
            }

            $documents = $request->boolean('group_by_school')
                ? $this->groupParticipantsBySchool($participants)
                : $participants;

            foreach ($documents as $index => $participant) {
                $content = $this->replaceParticipantPlaceholders($template->content, $participant);
                $documentName = $this->buildDocumentName($request->name, $participant, $index + 1);

                File::create([
                    'name' => $documentName,
                    'content' => $content,
                    'type' => $template->type,
                    'size' => $this->calculateSize($content),
                    'page_format' => File::normalizePageFormat($template->page_format),
                    'page_background' => File::normalizePageBackground($template->page_background),
                    'user_id' => Auth::id(),
                ]);
            }

            return redirect()->route('home')
                ->with('success', 'Создано документов: ' . count($documents));
        }

        $file = File::create([
            'name' => $request->name,
            'content' => $template->content,
            'type' => $template->type,
            'size' => $this->calculateSize($template->content),
            'page_format' => File::normalizePageFormat($template->page_format),
            'page_background' => File::normalizePageBackground($template->page_background),
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('editor.edit', $file->id)
            ->with('success', 'Файл создан из шаблона');
    }

    /**
     * Создать пустой файл.
     */
    public function storeEmpty(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:diploma,certificate,attestat,spravka,other',
        ]);

        $baseTemplate = '<div>Начните редактирование документа...</div>';

        $file = File::create([
            'name' => $request->name,
            'content' => $baseTemplate,
            'type' => $request->type,
            'size' => $this->calculateSize($baseTemplate),
            'page_format' => File::DEFAULT_PAGE_FORMAT,
            'page_background' => File::DEFAULT_PAGE_BACKGROUND,
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('editor.edit', $file->id)
            ->with('success', 'Пустой файл создан');
    }

    /**
     * Редактировать файл.
     */
    public function edit($id)
    {
        $file = File::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('editor.edit', compact('file'));
    }

    /**
     * Сохранить изменения в файле.
     */
    public function update(Request $request, $id)
    {
        $file = File::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $request->validate([
            'content' => 'required|string',
            'name' => 'required|string|max:255',
            'page_format' => 'nullable|string|in:' . implode(',', array_keys(File::getPageFormatOptions())),
            'page_background' => ['nullable', 'string', 'max:1000000'],
        ]);

        $file->update([
            'name' => $request->name,
            'content' => $request->content,
            'size' => $this->calculateSize($request->content),
            'page_format' => File::normalizePageFormat($request->page_format),
            'page_background' => File::normalizePageBackground($request->page_background),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Сохранить файл как шаблон.
     */
    public function saveAsTemplate(Request $request, $id)
    {
        $file = File::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $request->validate([
            'template_name' => 'required|string|max:255',
            'is_public' => 'boolean',
        ]);

        Template::create([
            'name' => $request->template_name,
            'content' => $file->content,
            'type' => $file->type,
            'page_format' => File::normalizePageFormat($file->page_format),
            'page_background' => File::normalizePageBackground($file->page_background),
            'category' => $request->category,
            'is_public' => $request->boolean('is_public', false),
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Шаблон сохранен');
    }

    /**
     * Рассчитать размер содержимого.
     */
    public function importParticipants(Request $request, $id)
    {
        $file = File::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $request->validate([
            'participants_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $participants = $this->extractParticipantsFromExcel($request->file('participants_file'));

        if (count($participants) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Не удалось найти ФИО в файле. Используйте первую колонку или заголовок "ФИО".',
            ], 422);
        }

        foreach ($participants as $index => $participant) {
            $content = $this->replaceParticipantPlaceholders($file->content, $participant);
            $documentName = $this->buildDocumentName($file->name, $participant, $index + 1);

            File::create([
                'name' => $documentName,
                'content' => $content,
                'type' => $file->type,
                'size' => $this->calculateSize($content),
                'page_format' => File::normalizePageFormat($file->page_format),
                'page_background' => File::normalizePageBackground($file->page_background),
                'user_id' => Auth::id(),
            ]);
        }

        return response()->json([
            'success' => true,
            'created' => count($participants),
            'message' => 'Создано документов: ' . count($participants),
        ]);
    }

    public function previewParticipants(Request $request, $id)
    {
        File::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $request->validate([
            'participants_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $participants = $this->extractParticipantsFromExcel($request->file('participants_file'));

        if (count($participants) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Не удалось найти ФИО в файле. Используйте первую колонку или заголовок "ФИО".',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'participants' => $participants,
            'count' => count($participants),
        ]);
    }

    public function importSelectedParticipants(Request $request, $id)
    {
        $file = File::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $validated = $request->validate([
            'participants' => 'required|array|min:1',
            'participants.*.fio' => 'required|string|max:255',
            'participants.*.school' => 'nullable|string|max:255',
            'group_by_school' => 'nullable|boolean',
        ]);

        $participants = array_values(array_filter(array_map(function ($participant) {
            return [
                'fio' => trim((string) ($participant['fio'] ?? '')),
                'school' => trim((string) ($participant['school'] ?? '')),
            ];
        }, $validated['participants']), fn ($participant) => $participant['fio'] !== ''));

        if (count($participants) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Список выбранных ФИО пуст.',
            ], 422);
        }

        $documents = $request->boolean('group_by_school')
            ? $this->groupParticipantsBySchool($participants)
            : $participants;

        foreach ($documents as $index => $participant) {
            $content = $this->replaceParticipantPlaceholders($file->content, $participant);
            $documentName = $this->buildDocumentName($file->name, $participant, $index + 1);

            File::create([
                'name' => $documentName,
                'content' => $content,
                'type' => $file->type,
                'size' => $this->calculateSize($content),
                'page_format' => File::normalizePageFormat($file->page_format),
                'page_background' => File::normalizePageBackground($file->page_background),
                'user_id' => Auth::id(),
            ]);
        }

        return response()->json([
            'success' => true,
            'created' => count($documents),
            'message' => 'Создано документов: ' . count($documents),
        ]);
    }

    private function groupParticipantsBySchool(array $participants): array
    {
        $groups = [];

        foreach ($participants as $participant) {
            $participant = $this->normalizeParticipant($participant);
            $school = $participant['school'] !== '' ? $participant['school'] : 'Без школы';

            if (!isset($groups[$school])) {
                $groups[$school] = [
                    'fio' => '',
                    'school' => $school,
                    'participants' => [],
                    'is_group' => true,
                ];
            }

            $groups[$school]['participants'][] = [
                'fio' => $participant['fio'],
                'school' => $school,
            ];
        }

        return array_map(function ($group) {
            $group['fio'] = implode(', ', array_column($group['participants'], 'fio'));

            return $group;
        }, array_values($groups));
    }

    private function calculateSize($content)
    {
        $size = strlen($content);

        if ($size < 1024) {
            return $size . ' B';
        }

        if ($size < 1048576) {
            return round($size / 1024, 2) . ' KB';
        }

        return round($size / 1048576, 2) . ' MB';
    }

    /**
     * Извлечь список участников (ФИО) из Excel/CSV файла.
     */
    private function extractParticipantsFromExcel($file): array
    {
        $sheets = Excel::toArray([], $file);
        if (empty($sheets)) {
            return [];
        }

        $rows = $sheets[0] ?? [];
        if (empty($rows)) {
            return [];
        }

        $headerIndex = null;
        $nameColumnIndex = null;
        $schoolColumnIndex = null;

        foreach ($rows as $rowIndex => $row) {
            if (!is_array($row) || empty($row)) {
                continue;
            }

            foreach ($row as $columnIndex => $cellValue) {
                $normalized = mb_strtolower(trim((string) $cellValue));
                if ($this->isNameColumn($normalized)) {
                    $headerIndex = $rowIndex;
                    $nameColumnIndex = $columnIndex;
                }

                if ($this->isSchoolColumn($normalized)) {
                    $headerIndex = $rowIndex;
                    $schoolColumnIndex = $columnIndex;
                }

                if ($nameColumnIndex !== null && $schoolColumnIndex !== null) {
                    break 2;
                }
            }
        }

        if ($nameColumnIndex === null) {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                foreach ($row as $columnIndex => $cellValue) {
                    if (trim((string) $cellValue) !== '') {
                        $nameColumnIndex = $columnIndex;
                        break 2;
                    }
                }
            }
        }

        if ($nameColumnIndex === null) {
            return [];
        }

        $participants = [];

        foreach ($rows as $rowIndex => $row) {
            if (!is_array($row)) {
                continue;
            }

            if ($headerIndex !== null && $rowIndex <= $headerIndex) {
                continue;
            }

            $name = trim((string) ($row[$nameColumnIndex] ?? ''));
            $school = $schoolColumnIndex !== null
                ? trim((string) ($row[$schoolColumnIndex] ?? ''))
                : '';

            if ($name !== '') {
                $participants[] = [
                    'fio' => $name,
                    'school' => $school,
                ];
            }
        }

        return $participants;
    }

    private function isNameColumn(string $value): bool
    {
        return preg_match('/ф\\.?\\s*и\\.?\\s*о\\.?/u', $value)
            || str_contains($value, 'фио')
            || str_contains($value, 'фамил')
            || str_contains($value, 'участник')
            || str_contains($value, 'full name')
            || str_contains($value, 'student')
            || str_contains($value, 'name');
    }

    private function isSchoolColumn(string $value): bool
    {
        return str_contains($value, 'школ')
            || str_contains($value, 'school')
            || str_contains($value, 'образователь')
            || str_contains($value, 'учеб');
    }

    /**
     * Подставить ФИО в шаблон документа.
     */
    private function replaceParticipantPlaceholders(string $content, array|string $participant): string
    {
        $participant = $this->normalizeParticipant($participant);

        $fioPlaceholders = [
            '{{fio}}',
            '{{ fio }}',
            '{{ФИО}}',
            '{{ ФИО }}',
            '{fio}',
            '{ФИО}',
            '[fio]',
            '[ФИО]',
            '%fio%',
            '%ФИО%',
        ];

        $schoolPlaceholders = [
            '{{school}}',
            '{{ school }}',
            '{{школа}}',
            '{{ школа }}',
            '{{Школа}}',
            '{{ Школа }}',
            '{school}',
            '{школа}',
            '{Школа}',
            '[school]',
            '[школа]',
            '[Школа]',
            '[ШКОЛА]',
            '%school%',
            '%школа%',
            '%Школа%',
            '%ШКОЛА%',
        ];

        $content = $this->replaceIndexedParticipantPlaceholders($content, $participant['participants']);
        $content = str_replace($fioPlaceholders, $this->buildParticipantNamesHtml($participant), $content);

        return str_replace($schoolPlaceholders, $participant['school'], $content);
    }

    private function replaceIndexedParticipantPlaceholders(string $content, array $participants): string
    {
        $limit = max(10, count($participants));

        for ($index = 1; $index <= $limit; $index++) {
            $name = $participants[$index - 1]['fio'] ?? '';
            $placeholders = [
                '{{fio' . $index . '}}',
                '{{ fio' . $index . ' }}',
                '{{fio_' . $index . '}}',
                '{{ fio_' . $index . ' }}',
                '{{ФИО' . $index . '}}',
                '{{ ФИО' . $index . ' }}',
                '{fio' . $index . '}',
                '{fio_' . $index . '}',
                '{ФИО' . $index . '}',
                '[fio' . $index . ']',
                '[fio_' . $index . ']',
                '[ФИО' . $index . ']',
                '[участник' . $index . ']',
                '[Участник' . $index . ']',
                '%fio' . $index . '%',
                '%fio_' . $index . '%',
                '%ФИО' . $index . '%',
            ];

            $content = str_replace($placeholders, $name, $content);
        }

        return $content;
    }

    private function buildParticipantNamesHtml(array $participant): string
    {
        if (count($participant['participants']) <= 1) {
            return $participant['fio'];
        }

        return implode('<br>', array_map(
            fn ($item) => htmlspecialchars($item['fio'], ENT_QUOTES, 'UTF-8'),
            $participant['participants']
        ));
    }

    /**
     * Сформировать название документа для конкретного участника.
     */
    private function buildDocumentName(string $baseName, array|string $participant, int $rowNumber): string
    {
        $participant = $this->normalizeParticipant($participant);
        $documentName = $this->replaceParticipantPlaceholders($baseName, $participant);
        $documentName = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', $documentName)));

        if ($documentName === $baseName) {
            $suffix = $participant['is_group'] && $participant['school'] !== ''
                ? $participant['school']
                : $participant['fio'];
            $documentName = trim($baseName) . ' - ' . $suffix;
        }

        if ($documentName === '') {
            $documentName = 'Документ #' . $rowNumber;
        }

        return mb_substr($documentName, 0, 255);
    }

    private function normalizeParticipant(array|string $participant): array
    {
        if (is_array($participant)) {
            $items = array_values(array_filter(array_map(function ($item) {
                return [
                    'fio' => trim((string) ($item['fio'] ?? '')),
                    'school' => trim((string) ($item['school'] ?? '')),
                ];
            }, $participant['participants'] ?? []), fn ($item) => $item['fio'] !== ''));
            $fio = trim((string) ($participant['fio'] ?? ''));
            $school = trim((string) ($participant['school'] ?? ''));

            if (count($items) === 0 && $fio !== '') {
                $items[] = [
                    'fio' => $fio,
                    'school' => $school,
                ];
            }

            return [
                'fio' => $fio,
                'school' => $school,
                'participants' => $items,
                'is_group' => (bool) ($participant['is_group'] ?? count($items) > 1),
            ];
        }

        return [
            'fio' => trim($participant),
            'school' => '',
            'participants' => [
                [
                    'fio' => trim($participant),
                    'school' => '',
                ],
            ],
            'is_group' => false,
        ];
    }

    public function uploadBackground(Request $request)
    {
        $request->validate([
            'image' => 'required|image|max:5120',
        ]);

        $path = $request->file('image')->store('backgrounds', 'public');

        return response()->json([
            'url' => asset('storage/' . $path)
        ]);
    }
}
