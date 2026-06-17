<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class FileController extends Controller
{
    /**
     * Получить все файлы пользователя
     */
    public function index(Request $request)
    {
        $files = File::where('user_id', Auth::id())
                    ->latest()
                    ->get()
                    ->map(function ($file) {
                        return [
                            'id' => $file->id,
                            'name' => $file->name,
                            'type' => $file->type,
                            'size' => $file->size,
                            'content' => $file->content,
                            'created_at' => $file->created_at->format('d.m.Y H:i'),
                            'updated_at' => $file->updated_at->format('d.m.Y H:i'),
                        ];
                    });

        return response()->json($files);
    }

    /**
     * Создать новый файл
     */
    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'name' => 'required|string|max:255',
    //         'type' => 'required|string|in:diploma,certificate,attestat,spravka,other',
    //         'content' => 'nullable|string',
    //     ]);

    //     $file = File::create([
    //         'name' => $request->name,
    //         'content' => $request->content ?? '',
    //         'type' => $request->type,
    //         'size' => '0 KB',
    //         'user_id' => Auth::id(),
    //     ]);

    //     return response()->json([
    //         'id' => $file->id,
    //         'name' => $file->name,
    //         'type' => $file->type,
    //         'size' => $file->size,
    //         'content' => $file->content,
    //         'created_at' => $file->created_at->format('d.m.Y H:i'),
    //         'message' => 'Файл создан'
    //     ], 201);
    // }

    /**
     * Показать конкретный файл
     */
    public function show($id)
    {
        $file = File::where('id', $id)
                    ->where('user_id', Auth::id())
                    ->firstOrFail();

        return response()->json([
            'id' => $file->id,
            'name' => $file->name,
            'type' => $file->type,
            'size' => $file->size,
            'content' => $file->content,
            'created_at' => $file->created_at->format('d.m.Y H:i'),
            'updated_at' => $file->updated_at->format('d.m.Y H:i'),
        ]);
    }

    /**
     * Обновить файл
     */
    public function update(Request $request, $id)
    {
        $file = File::where('id', $id)
                    ->where('user_id', Auth::id())
                    ->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:diploma,certificate,attestat,spravka,other',
            'content' => 'nullable|string',
        ]);

        $file->update([
            'name' => $request->name,
            'content' => $request->content,
            'type' => $request->type,
        ]);

        return response()->json([
            'id' => $file->id,
            'name' => $file->name,
            'type' => $file->type,
            'content' => $file->content,
            'updated_at' => $file->updated_at->format('d.m.Y H:i'),
            'message' => 'Файл обновлен'
        ]);
    }

    /**
     * Удалить файл
     */
    public function destroy($id)
    {
        $file = File::where('id', $id)
                    ->where('user_id', Auth::id())
                    ->firstOrFail();

        $file->delete();

        return response()->json([
            'message' => 'Файл удален'
        ]);
    }

    /**
     * Поиск файлов
     */
    public function search(Request $request)
    {
        $search = $request->query('search');
        
        $query = File::where('user_id', Auth::id());
        
        if ($search) {
            $query->where('name', 'LIKE', "%{$search}%");
        }
        
        $files = $query->latest()->get()->map(function ($file) {
            return [
                'id' => $file->id,
                'name' => $file->name,
                'type' => $file->type,
                'size' => $file->size,
                'content' => $file->content,
                'created_at' => $file->created_at->format('d.m.Y H:i'),
            ];
        });
        
        return response()->json($files);
    }

    public function share(Request $request, File $file)
    {
        // Проверяем, что пользователь владелец файла
        if ($file->user_id !== auth()->id()) {
            return response()->json(['error' => 'Нет доступа'], 403);
        }
        
        // Сохраняем настройки
        $file->update([
            'can_edit' => $request->can_edit,
            'share_token' => Str::random(32), // Генерируем уникальный токен для доступа
        ]);
        
        return response()->json([
            'message' => 'Настройки доступа сохранены',
            'share_url' => url("/shared/{$file->id}/{$file->share_token}")
        ]);
    }

    public function download(File $file)
{
    if ($file->user_id !== auth()->id()) {
        abort(403, '��� ������� � ����� �����');
    }

    $html = $this->buildPdfHtml($file->content ?? '');

    $pdf = Pdf::loadHTML($html);
    $pdf->setPaper('A4', 'portrait');
    $pdf->setOptions([
        'defaultFont' => 'DejaVu Sans',
        'isHtml5ParserEnabled' => true,
        'isRemoteEnabled' => true,
        'dpi' => 96,
    ]);

    return $pdf->download($this->generateFilename($file));
}

/**
 * Build HTML for PDF with maximum visual fidelity to editor content.
 */
private function buildPdfHtml(string $content): string
{
    $trimmed = trim($content);

    if ($trimmed === '') {
        return '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"></head><body></body></html>';
    }

    if (stripos($trimmed, '<html') !== false) {
        return $trimmed;
    }

    return '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><style>'
        . '@page{margin:0;}html,body{margin:0;padding:0;}'
        . 'body{font-family:DejaVu Sans,sans-serif;}'
        . 'img{max-width:100%;height:auto;}'
        . 'table{border-collapse:collapse;width:100%;}'
        . '</style></head><body>' . $content . '</body></html>';
}

private function getTypeName($type)
    {
        $types = [
            'diploma' => 'Диплом',
            'certificate' => 'Сертификат',
            'attestat' => 'Аттестат',
            'spravka' => 'Справка',
        ];
        
        return $types[$type] ?? 'Документ';
    }

    private function generateFilename(File $file)
    {
        // Убираем спецсимволы и транслитерируем кириллицу
        $name = preg_replace('/[^\p{L}\p{N}\s]/u', '', $file->name);
        $name = $this->transliterate($name);
        $name = str_replace(' ', '_', $name);
        
        return $name . '.pdf';
    }
    
    /**
     * Простая транслитерация кириллицы в латиницу
     */
    private function transliterate($text)
    {
        $cyr = [
            'а','б','в','г','д','е','ё','ж','з','и','й','к','л','м','н','о','п',
            'р','с','т','у','ф','х','ц','ч','ш','щ','ъ','ы','ь','э','ю','я',
            'А','Б','В','Г','Д','Е','Ё','Ж','З','И','Й','К','Л','М','Н','О','П',
            'Р','С','Т','У','Ф','Х','Ц','Ч','Ш','Щ','Ъ','Ы','Ь','Э','Ю','Я'
        ];
        
        $lat = [
            'a','b','v','g','d','e','yo','zh','z','i','y','k','l','m','n','o','p',
            'r','s','t','u','f','h','ts','ch','sh','sch','','y','','e','yu','ya',
            'A','B','V','G','D','E','Yo','Zh','Z','I','Y','K','L','M','N','O','P',
            'R','S','T','U','F','H','Ts','Ch','Sh','Sch','','Y','','E','Yu','Ya'
        ];
        
        return str_replace($cyr, $lat, $text);
    }
}
