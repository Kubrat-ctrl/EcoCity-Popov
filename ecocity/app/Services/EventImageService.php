<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Изображения мероприятий (только GD): превью 400×225 и 1200×675, WebP, обрезка по центру, оригинал не сохраняется. */
class EventImageService
{
    private const SIZES = [400 => 225, 1200 => 675];

    /** @return string базовое имя файлов (без суффикса размера) */
    public function store(UploadedFile $file): string
    {
        if (! function_exists('imagewebp')) {
            throw new BusinessRuleException(trans('events.gd_missing'));
        }
        // тип определяется по содержимому, а не по расширению
        $type = @getimagesize($file->getRealPath())[2] ?? null;
        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
            default => false,
        };
        if (! $src) {
            throw new BusinessRuleException(trans('events.image_broken'));
        }
        imagepalettetotruecolor($src);

        $base = Str::random(32);
        foreach (self::SIZES as $w => $h) {
            $dst = $this->cropToSize($src, $w, $h);
            ob_start();
            imagewebp($dst, null, 85);
            Storage::disk('public')->put("events/{$base}-{$w}.webp", (string) ob_get_clean());
        }

        return $base;
    }

    public function delete(?string $base): void
    {
        if ($base) {
            Storage::disk('public')->delete(array_map(fn ($w) => "events/{$base}-{$w}.webp", array_keys(self::SIZES)));
        }
    }

    private function cropToSize(\GdImage $src, int $w, int $h): \GdImage
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        // область исходника с нужным соотношением сторон, по центру
        if ($sw / $sh > $w / $h) {
            $cw = (int) round($sh * $w / $h);
            $ch = $sh;
        } else {
            $cw = $sw;
            $ch = (int) round($sw * $h / $w);
        }
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, intdiv($sw - $cw, 2), intdiv($sh - $ch, 2), $w, $h, $cw, $ch);

        return $dst;
    }
}
