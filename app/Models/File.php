<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    use HasFactory;

    public const DEFAULT_PAGE_FORMAT = 'a4';
    public const DEFAULT_PAGE_BACKGROUND = '#ffffff';

    public const PAGE_FORMATS = [
        'a6' => [
            'label' => 'A6',
            'width_mm' => 105,
            'height_mm' => 148,
        ],
        'a6_landscape' => [
            'label' => 'A6 альбомный',
            'width_mm' => 148,
            'height_mm' => 105,
        ],
        'a5' => [
            'label' => 'A5',
            'width_mm' => 148,
            'height_mm' => 210,
        ],
        'a5_landscape' => [
            'label' => 'A5 альбомный',
            'width_mm' => 210,
            'height_mm' => 148,
        ],
        'a4' => [
            'label' => 'A4',
            'width_mm' => 210,
            'height_mm' => 297,
        ],
        'a4_landscape' => [
            'label' => 'A4 альбомный',
            'width_mm' => 297,
            'height_mm' => 210,
        ],
        'a3' => [
            'label' => 'A3',
            'width_mm' => 297,
            'height_mm' => 420,
        ],
        'a3_landscape' => [
            'label' => 'A3 альбомный',
            'width_mm' => 420,
            'height_mm' => 297,
        ],
        'letter' => [
            'label' => 'Letter',
            'width_mm' => 215.9,
            'height_mm' => 279.4,
        ],
        'letter_landscape' => [
            'label' => 'Letter альбомный',
            'width_mm' => 279.4,
            'height_mm' => 215.9,
        ],
        'legal' => [
            'label' => 'Legal',
            'width_mm' => 215.9,
            'height_mm' => 355.6,
        ],
        'legal_landscape' => [
            'label' => 'Legal альбомный',
            'width_mm' => 355.6,
            'height_mm' => 215.9,
        ],
        '3x4' => [
            'label' => '3:4 портрет',
            'width_mm' => 222.75,
            'height_mm' => 297,
        ],
        '4x3' => [
            'label' => '4:3 альбомный',
            'width_mm' => 297,
            'height_mm' => 222.75,
        ],
        '16x9' => [
            'label' => '16:9 альбомный',
            'width_mm' => 297,
            'height_mm' => 167.06,
        ],
        '9x16' => [
            'label' => '9:16 портрет',
            'width_mm' => 167.06,
            'height_mm' => 297,
        ],
        'square' => [
            'label' => 'Квадрат',
            'width_mm' => 210,
            'height_mm' => 210,
        ],
    ];

    protected $fillable = [
        'name',
        'content',
        'type',
        'size',
        'user_id',
        'page_format',
        'page_background',
        'is_favorite',
    ];

    protected $attributes = [
        'page_format' => self::DEFAULT_PAGE_FORMAT,
        'page_background' => self::DEFAULT_PAGE_BACKGROUND,
        'is_favorite' => false,
    ];

    protected $casts = [
        'is_favorite' => 'boolean',
    ];

    public static function getPageFormatOptions(): array
    {
        return self::PAGE_FORMATS;
    }

    public static function normalizePageFormat(?string $pageFormat): string
    {
        $pageFormat = strtolower(trim((string) $pageFormat));

        return array_key_exists($pageFormat, self::PAGE_FORMATS)
            ? $pageFormat
            : self::DEFAULT_PAGE_FORMAT;
    }

    public static function normalizePageBackground($value)
    {
        if (!$value) {
            return self::DEFAULT_PAGE_BACKGROUND;
        }

        return $value;
    }

    public function getPageFormatConfig(): array
    {
        return self::PAGE_FORMATS[self::normalizePageFormat($this->page_format)];
    }

    public function getPageFormatLabel(): string
    {
        return $this->getPageFormatConfig()['label'];
    }

    public function getPageFormatDimensionsLabel(): string
    {
        $format = $this->getPageFormatConfig();

        return $this->formatMillimeters($format['width_mm']) . ' × ' . $this->formatMillimeters($format['height_mm']) . ' мм';
    }

    public function getPageBackground(): string
    {
        return self::normalizePageBackground($this->page_background);
    }

    public function getPdfPaperDimensions(): array
    {
        $format = $this->getPageFormatConfig();

        return [
            0,
            0,
            $this->millimetersToPoints($format['width_mm']),
            $this->millimetersToPoints($format['height_mm']),
        ];
    }

    private function millimetersToPoints(float $millimeters): float
    {
        return $millimeters * 72 / 25.4;
    }

    private function formatMillimeters(float $millimeters): string
    {
        $rounded = round($millimeters, 2);

        if (fmod($rounded, 1.0) === 0.0) {
            return (string) (int) $rounded;
        }

        return rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function belongsToUser($userId)
    {
        return $this->user_id === $userId;
    }
}
