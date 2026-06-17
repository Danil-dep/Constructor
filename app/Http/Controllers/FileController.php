<?php

namespace App\Http\Controllers;

use App\Mail\FileSharedMail;
use App\Models\File;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use ZipArchive;

class FileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $sort = $request->query('sort', 'date_desc');
        $type = $request->query('type', 'all');
        $favorite = $request->query('favorite') === '1' ? '1' : 'all';
        $perPage = 10;
        $allowedSorts = ['date_asc', 'date_desc', 'name_asc', 'name_desc', 'size_asc', 'size_desc', 'type_asc', 'type_desc'];
        $allowedTypes = ['all', 'diploma', 'certificate', 'attestat', 'spravka', 'other'];

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'date_desc';
        }

        if (!in_array($type, $allowedTypes, true)) {
            $type = 'all';
        }

        $query = File::where('user_id', Auth::id());

        if ($type !== 'all') {
            $query->where('type', $type);
        }

        if ($favorite === '1') {
            $query->where('is_favorite', true);
        }

        if (str_starts_with($sort, 'size_')) {
            $sortedFiles = $query->get()->sortBy(
                fn (File $file) => $this->fileSizeToBytes($file->size),
                SORT_REGULAR,
                $sort === 'size_desc'
            )->values();

            $page = LengthAwarePaginator::resolveCurrentPage();
            $files = new LengthAwarePaginator(
                $sortedFiles->forPage($page, $perPage)->values(),
                $sortedFiles->count(),
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
        } else {
            [$column, $direction] = match ($sort) {
                'date_asc' => ['created_at', 'asc'],
                'name_asc' => ['name', 'asc'],
                'name_desc' => ['name', 'desc'],
                'type_asc' => ['type', 'asc'],
                'type_desc' => ['type', 'desc'],
                default => ['created_at', 'desc'],
            };

            $files = $query->orderBy($column, $direction)
                ->paginate($perPage)
                ->withQueryString();
        }

        return view('files.index', compact('files', 'sort', 'type', 'favorite'));
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $file = File::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('files.show', compact('file'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $file = File::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $file->delete();

        return redirect()->route('home')->with('success', 'Файл удален');
    }

    public function toggleFavorite(Request $request, File $file)
    {
        if ($file->user_id !== Auth::id()) {
            abort(403, 'Нет доступа к этому файлу');
        }

        $file->forceFill([
            'is_favorite' => !$file->is_favorite,
        ])->save();

        return back()->with('success', $file->is_favorite
            ? 'Документ добавлен в избранное.'
            : 'Документ удален из избранного.');
    }

    public function bulkDestroy(Request $request)
    {
        $files = $this->selectedUserFiles($request);
        $count = $files->count();

        File::whereIn('id', $files->pluck('id'))
            ->where('user_id', Auth::id())
            ->delete();

        return back()->with('success', 'Удалено документов: ' . $count);
    }

    public function share(Request $request, File $file)
    {
        if ($file->user_id !== Auth::id()) {
            abort(403, 'Нет доступа к этому файлу');
        }

        $validated = $request->validate([
            'recipient_email' => ['required', 'email'],
        ]);

        $user = $request->user();
        $recipientEmail = $this->rememberRecipientEmail($user, $validated['recipient_email']);

        $pdf = $this->makePdf($file);

        try {
            Mail::to($recipientEmail)->send(new FileSharedMail(
                $file,
                $user,
                $pdf->output(),
                $this->generateFilename($file)
            ));
        } catch (TransportExceptionInterface $exception) {
            Log::error('Mail send failed while sharing file.', [
                'file_id' => $file->id,
                'recipient_email' => $recipientEmail,
                'message' => $exception->getMessage(),
            ]);

            $errorMessage = str_contains(mb_strtolower($exception->getMessage()), 'timed out')
                ? 'Почтовый сервер недоступен с этого компьютера. Проверьте сеть, антивирус, фаервол или блокировку SMTP-портов.'
                : 'Не удалось отправить письмо. Проверьте настройки почты и попробуйте снова.';

            return back()->withInput()->withErrors([
                'recipient_email' => $errorMessage,
            ]);
        }

        return redirect()
            ->route('home')
            ->with('success', 'Файл отправлен на ' . $recipientEmail);
    }

    public function bulkShare(Request $request)
    {
        $files = $this->selectedUserFiles($request);

        $validated = $request->validate([
            'recipient_email' => ['required', 'email'],
        ]);

        $user = $request->user();
        $recipientEmail = $this->rememberRecipientEmail($user, $validated['recipient_email']);
        $attachments = [];

        foreach ($files as $file) {
            $attachments[] = [
                'content' => $this->makePdf($file)->output(),
                'filename' => $this->makeUniqueFilename(
                    array_column($attachments, 'filename'),
                    $this->generateFilename($file)
                ),
            ];
        }

        try {
            Mail::send('emails.files-bulk-shared', [
                'files' => $files,
                'sender' => $user,
            ], function ($message) use ($recipientEmail, $attachments, $files) {
                $message->to($recipientEmail)
                    ->subject('Вам отправлены документы: ' . $files->count());

                foreach ($attachments as $attachment) {
                    $message->attachData($attachment['content'], $attachment['filename'], [
                        'mime' => 'application/pdf',
                    ]);
                }
            });
        } catch (TransportExceptionInterface $exception) {
            Log::error('Mail send failed while sharing selected files.', [
                'file_ids' => $files->pluck('id')->all(),
                'recipient_email' => $recipientEmail,
                'message' => $exception->getMessage(),
            ]);

            $errorMessage = str_contains(mb_strtolower($exception->getMessage()), 'timed out')
                ? 'Почтовый сервер недоступен с этого компьютера. Проверьте сеть, антивирус, фаервол или блокировку SMTP-портов.'
                : 'Не удалось отправить письмо. Проверьте настройки почты и попробуйте снова.';

            return back()->withInput()->withErrors([
                'recipient_email' => $errorMessage,
            ]);
        }

        return back()->with('success', 'Выбранные документы отправлены на ' . $recipientEmail);
    }

    public function clearSavedEmails(Request $request)
    {
        $validated = $request->validate([
            'emails' => ['required', 'array', 'min:1'],
            'emails.*' => ['required', 'email'],
        ]);

        $selectedEmails = collect($validated['emails'])
            ->map(fn ($email) => mb_strtolower(trim((string) $email)))
            ->unique();

        $user = $request->user();

        $remainingEmails = collect($user->shared_recipient_emails ?? [])
            ->reject(fn ($email) => $selectedEmails->contains(mb_strtolower(trim((string) $email))))
            ->values()
            ->all();

        $user->forceFill([
            'shared_recipient_emails' => $remainingEmails,
        ])->save();

        return redirect()
            ->route('home')
            ->with('success', 'Выбранные email-адреса удалены из списка.');
    }

    public function download(File $file)
    {
        if ($file->user_id !== Auth::id()) {
            abort(403, 'Нет доступа к этому файлу');
        }

        return $this->makeBinaryPdfResponse($file);
    }

    public function bulkDownload(Request $request)
    {
        if (!class_exists(ZipArchive::class)) {
            return back()->withErrors([
                'files' => 'На сервере не включено расширение ZipArchive для создания архива.',
            ]);
        }

        $files = $this->selectedUserFiles($request);
        $directory = storage_path('app/temp');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $zipPath = tempnam($directory, 'selected-documents-');
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::OVERWRITE) !== true) {
            return back()->withErrors([
                'files' => 'Не удалось создать архив с выбранными документами.',
            ]);
        }

        $filenames = [];

        foreach ($files as $file) {
            $filename = $this->makeUniqueFilename($filenames, $this->generateFilename($file));
            $filenames[] = $filename;
            $zip->addFromString($filename, $this->makePdf($file)->output());
        }

        $zip->close();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response()
            ->download($zipPath, 'documents_' . now()->format('Ymd_His') . '.zip', [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }

    private function selectedUserFiles(Request $request)
    {
        $validated = $request->validate([
            'file_ids' => ['required', 'array', 'min:1'],
            'file_ids.*' => ['integer'],
        ]);

        $ids = collect($validated['file_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $files = File::where('user_id', Auth::id())
            ->whereIn('id', $ids)
            ->get();

        if ($files->count() !== $ids->count()) {
            abort(403, 'Нет доступа к одному или нескольким выбранным документам.');
        }

        return $files->sortBy(fn ($file) => $ids->search($file->id))->values();
    }

    private function rememberRecipientEmail($user, string $email): string
    {
        $recipientEmail = mb_strtolower(trim($email));

        $savedEmails = collect($user->shared_recipient_emails ?? [])
            ->map(fn ($savedEmail) => mb_strtolower(trim((string) $savedEmail)))
            ->filter()
            ->unique()
            ->values();

        if (!$savedEmails->contains($recipientEmail)) {
            $savedEmails->prepend($recipientEmail);
        }

        $user->forceFill([
            'shared_recipient_emails' => $savedEmails->take(20)->values()->all(),
        ])->save();

        return $recipientEmail;
    }

    private function makeUniqueFilename(array $existing, string $filename): string
    {
        if (!in_array($filename, $existing, true)) {
            return $filename;
        }

        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $index = 2;

        do {
            $candidate = $base . '_' . $index . ($extension ? '.' . $extension : '');
            $index++;
        } while (in_array($candidate, $existing, true));

        return $candidate;
    }

    private function fileSizeToBytes(?string $size): float
    {
        $size = trim((string) $size);

        if ($size === '') {
            return 0;
        }

        if (!preg_match('/^([\d.,]+)\s*(B|KB|MB|GB)?$/i', $size, $matches)) {
            return 0;
        }

        $value = (float) str_replace(',', '.', $matches[1]);
        $unit = strtoupper($matches[2] ?? 'B');

        return $value * match ($unit) {
            'GB' => 1024 ** 3,
            'MB' => 1024 ** 2,
            'KB' => 1024,
            default => 1,
        };
    }

    private function makePdf(File $file)
    {
        $html = $this->buildPdfHtml($file);

        $pdf = Pdf::loadHTML($html);
        $pdf->setPaper($file->getPdfPaperDimensions());
        $pdf->setOptions([
            'defaultFont' => 'DejaVu Sans',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'dpi' => 72,
        ]);

        return $pdf;
    }

    private function makeBinaryPdfResponse(File $file): Response
    {
        $pdfContent = $this->makePdf($file)->output();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $this->generateFilename($file) . '"',
            'Content-Length' => (string) strlen($pdfContent),
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'Pragma' => 'public',
        ]);
    }

    private function buildPdfHtml(File $file): string
    {
        $content = $file->content ?? '';
        $normalized = $this->normalizePdfHtml($content);
        $body = $normalized['body'];
        $head = $normalized['head'];
        $trimmed = trim($body);
        $pageBackground = $this->buildPdfPageBackground($file->getPageBackground(), $file->getPageFormatConfig());
        $isFullBleed = $this->isFullBleedDocument($file, $body);
        $rootClass = 'pdf-page-root' . ($isFullBleed ? ' pdf-page-root--full-bleed' : '');

        if (stripos($trimmed, '<html') !== false) {
            return $this->normalizePdfHtml($trimmed)['body'];
        }

        $body = preg_replace_callback(
            '#<img[^>]+src="([^"]+)"#i',
            function ($matches) {
                $src = $matches[1];

                // если уже полный URL — оставляем
                if (str_starts_with($src, 'http')) {
                    return $matches[0];
                }

                // если storage путь — делаем абсолютный
                if (str_starts_with($src, '/storage')) {
                    $absolute = asset(ltrim($src, '/'));
                    return str_replace($src, $absolute, $matches[0]);
                }

                return $matches[0];
            },
            $body
        ) ?? $body;

        return '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8">' . $head . '<style>'
            . '@page{margin:0;}*,*::before,*::after{box-sizing:border-box;}html,body{margin:0;padding:0;width:100%;height:100%;}'
            . 'body{margin:0;padding:0;font-family:DejaVu Sans,sans-serif;font-size:16px;line-height:1;' . $pageBackground['styles'] . '}'
            . '.pdf-page-background{position:fixed;left:0;top:0;width:100%;height:100%;z-index:0;}'
            . '.pdf-page-background img{width:100%;height:100%;max-width:none;}'
            . '.pdf-page-root{position:relative;z-index:1;width:100%;min-height:100%;padding:0;margin:0;font-family:DejaVu Sans,sans-serif;font-size:16px;line-height:1;}'
            . '.pdf-page-root--full-bleed{padding:0;}'
            . '.pdf-page-root--full-bleed>.certificate{width:100%;min-height:100% !important;}'
            . 'img{max-width:100%;width:100%;height:100%;}'
            . 'table{border-collapse:collapse;width:100%;table-layout:fixed;}'
            . '</style></head><body>' . $pageBackground['layer'] . '<div class="' . $rootClass . '">' . $body . '</div></body></html>';
    }

    private function isFullBleedDocument(File $file, string $body): bool
    {
        return $file->type === 'certificate'
            || preg_match('/class=["\'][^"\']*\bcertificate\b/i', $body);
    }

    private function buildPdfPageBackground(string $background, array $format): array
    {
        $background = trim(File::normalizePageBackground($background));

        if ($background === '' || preg_match('/^#[0-9a-f]{3,8}$/i', $background)) {
            return [
                'styles' => 'background-color:' . ($background ?: '#ffffff') . ';',
                'layer' => '',
            ];
        }

        if (str_starts_with($background, 'linear-gradient')) {
            $dataUri = $this->buildGradientDataUri($background, $format);

            if ($dataUri) {
                return [
                    'styles' => 'background-color:#ffffff;',
                    'layer' => $this->buildPdfBackgroundImageLayer($dataUri),
                ];
            }

            return [
                'styles' => 'background:' . $background . ';',
                'layer' => '',
            ];
        }

        $url = $this->resolvePdfImageSource($background);

        return [
            'styles' => 'background-color:#ffffff;',
            'layer' => $this->buildPdfBackgroundImageLayer($url),
        ];
    }

    private function buildPdfBackgroundImageLayer(string $src): string
    {
        return '<div class="pdf-page-background"><img src="'
            . htmlspecialchars($src, ENT_QUOTES, 'UTF-8')
            . '" alt=""></div>';
    }

    private function resolvePdfImageSource(string $url): string
    {
        $localPath = $this->resolveLocalPublicPath($url);

        if ($localPath && is_file($localPath)) {
            return $this->fileToDataUri($localPath);
        }

        if (str_starts_with($url, '/')) {
            return asset(ltrim($url, '/'));
        }

        return $url;
    }

    private function resolveLocalPublicPath(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: $url;

        if (!str_starts_with($path, '/storage/')) {
            return null;
        }

        $localPath = public_path(ltrim($path, '/'));

        return is_file($localPath) ? $localPath : null;
    }

    private function fileToDataUri(string $path): string
    {
        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }

    private function buildGradientDataUri(string $gradient, array $format): ?string
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        if (!preg_match('/^linear-gradient\((.+)\)$/i', trim($gradient), $matches)) {
            return null;
        }

        $parts = array_map('trim', explode(',', $matches[1]));
        if (count($parts) < 2) {
            return null;
        }

        $direction = 'to bottom';
        if (!preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $parts[0])) {
            $direction = array_shift($parts);
        }

        $from = $this->normalizeHexColor($parts[0] ?? '');
        $to = $this->normalizeHexColor($parts[1] ?? '');

        if (!$from || !$to) {
            return null;
        }

        $ratio = max(0.1, (float) ($format['height_mm'] ?? 297) / max(1, (float) ($format['width_mm'] ?? 210)));
        $width = 900;
        $height = max(1, (int) round($width * $ratio));
        $image = imagecreatetruecolor($width, $height);

        [$x1, $y1, $x2, $y2] = $this->gradientVector($direction);
        $length = (($x2 - $x1) ** 2) + (($y2 - $y1) ** 2);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $nx = $width > 1 ? $x / ($width - 1) : 0;
                $ny = $height > 1 ? $y / ($height - 1) : 0;
                $t = (($nx - $x1) * ($x2 - $x1) + ($ny - $y1) * ($y2 - $y1)) / $length;
                $t = max(0, min(1, $t));

                $red = (int) round($from[0] + ($to[0] - $from[0]) * $t);
                $green = (int) round($from[1] + ($to[1] - $from[1]) * $t);
                $blue = (int) round($from[2] + ($to[2] - $from[2]) * $t);

                imagesetpixel($image, $x, $y, imagecolorallocate($image, $red, $green, $blue));
            }
        }

        ob_start();
        imagepng($image);
        imagedestroy($image);
        $png = ob_get_clean();

        return $png ? 'data:image/png;base64,' . base64_encode($png) : null;
    }

    private function normalizeHexColor(string $color): ?array
    {
        $color = trim($color);

        if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color, $matches)) {
            return null;
        }

        $hex = $matches[1];
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private function gradientVector(string $direction): array
    {
        $direction = strtolower(trim($direction));

        return match ($direction) {
            'to right' => [0, 0, 1, 0],
            'to left' => [1, 0, 0, 0],
            'to top' => [0, 1, 0, 0],
            '45deg' => [0, 1, 1, 0],
            default => [0, 0, 0, 1],
        };
    }

    private function normalizePdfHtml(string $content): array
    {
        $content = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $content) ?? $content;
        $content = preg_replace('#\son\w+="[^"]*"#i', '', $content) ?? $content;
        $content = preg_replace("#\son\w+='[^']*'#i", '', $content) ?? $content;
        $content = trim($content);

        if ($content === '') {
            return ['head' => '', 'body' => ''];
        }

        $head = '';

        if (preg_match_all('#<style\b[^>]*>.*?</style>#is', $content, $matches)) {
            $head .= implode('', $matches[0]);
            $content = preg_replace('#<style\b[^>]*>.*?</style>#is', '', $content) ?? $content;
        }

        $content = preg_replace('#<meta\b[^>]*charset[^>]*>#i', '', $content) ?? $content;
        $content = preg_replace('#<title\b[^>]*>.*?</title>#is', '', $content) ?? $content;

        $content = preg_replace('#</?(html|head|body)\b[^>]*>#i', '', $content) ?? $content;

        $head .= '<style>'
            . '.certificate{min-height:100% !important;height:auto !important;}'
            . '</style>';

        return [
            'head' => $head,
            'body' => trim($content),
        ];
    }

    private function generateFilename(File $file): string
    {
        $name = preg_replace('/[^\p{L}\p{N}\s]/u', '', $file->name);
        $name = $this->transliterate($name);
        $name = str_replace(' ', '_', $name);

        return $name . '.pdf';
    }

    private function transliterate(string $text): string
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

    public function uploadBg(Request $request)
    {
        $request->validate([
            'file' => 'required|image|max:2048'
        ]);

        $path = $request->file('file')->store('backgrounds', 'public');

        return response()->json([
            'url' => '/storage/' . $path
        ]);
    }
}
