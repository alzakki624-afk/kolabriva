<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class RasterImage
{
    public function avatar(UploadedFile $file): string
    {
        return $this->normalize($file, 'avatar', 384, true);
    }

    public function content(UploadedFile $file): string
    {
        return $this->normalize($file, 'image', 1600, false);
    }

    private function normalize(UploadedFile $file, string $field, int $maxSide, bool $square): string
    {
        $path = $file->getPathname();
        $info = @getimagesize($path);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages([$field => 'Pilih gambar JPEG, PNG, atau WebP.']);
        }
        [$width, $height, $type] = $info;
        if ($width < 1 || $height < 1 || max($width, $height) > 6000 || $width * $height > 12582912) {
            throw ValidationException::withMessages([$field => 'Kecilkan gambar hingga 12,6 megapiksel dengan sisi terpanjang 6.000 piksel.']);
        }
        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
        };
        if (!$source || imagesx($source) !== $width || imagesy($source) !== $height) {
            throw ValidationException::withMessages([$field => 'Gambar tidak dapat dibaca. Pilih file lain.']);
        }

        $sourceWidth = $square ? min($width, $height) : $width;
        $sourceHeight = $square ? $sourceWidth : $height;
        $ratio = min(1, $maxSide / max($sourceWidth, $sourceHeight));
        $outWidth = $square ? $maxSide : max(1, (int) round($sourceWidth * $ratio));
        $outHeight = $square ? $maxSide : max(1, (int) round($sourceHeight * $ratio));
        $photo = imagecreatetruecolor($outWidth, $outHeight);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 245, 247, 250));
        imagecopyresampled($photo, $source, 0, 0, intdiv($width - $sourceWidth, 2), intdiv($height - $sourceHeight, 2),
            $outWidth, $outHeight, $sourceWidth, $sourceHeight);
        unset($source);

        // Apply camera orientation after resizing to bound peak memory.
        if ($type === IMAGETYPE_JPEG) {
            $metadata = @exif_read_data($path, 'IFD0');
            $orientation = (int) ($metadata['Orientation'] ?? 1);
            if (in_array($orientation, [2, 5, 7], true)) imageflip($photo, IMG_FLIP_HORIZONTAL);
            if ($orientation === 4) imageflip($photo, IMG_FLIP_VERTICAL);
            $angle = match ($orientation) { 3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0 };
            if ($angle !== 0) $photo = imagerotate($photo, $angle, 0);
        }

        ob_start();
        try {
            if (!imagejpeg($photo, null, 86)) throw new RuntimeException('JPEG encoding failed.');
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
