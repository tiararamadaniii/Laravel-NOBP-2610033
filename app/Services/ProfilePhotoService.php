<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProfilePhotoService
{
    public function storeAndOptimize(
        UploadedFile $file,
        User $user
    ): string {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi GD belum aktif.');
        }

        $rawBinary = file_get_contents($file->getRealPath());

        if ($rawBinary === false) {
            throw new RuntimeException('Gagal membaca file foto.');
        }

        $sourceImage = @imagecreatefromstring($rawBinary);

        if ($sourceImage === false) {
            throw new RuntimeException('File foto tidak valid.');
        }

        $sourceImage = $this->fixExifOrientation(
            $sourceImage,
            $file
        );

        $origWidth = imagesx($sourceImage);
        $origHeight = imagesy($sourceImage);

        $cropSize = min($origWidth, $origHeight);

        $srcX = (int) (($origWidth - $cropSize) / 2);
        $srcY = (int) (($origHeight - $cropSize) / 2);

        $targetSize = min($cropSize, 512);

        $canvas = imagecreatetruecolor(
            $targetSize,
            $targetSize
        );

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        $transparent = imagecolorallocatealpha(
            $canvas,
            0,
            0,
            0,
            127
        );

        imagefilledrectangle(
            $canvas,
            0,
            0,
            $targetSize,
            $targetSize,
            $transparent
        );

        imagecopyresampled(
            $canvas,
            $sourceImage,
            0,
            0,
            $srcX,
            $srcY,
            $targetSize,
            $targetSize,
            $cropSize,
            $cropSize
        );

        imagedestroy($sourceImage);

        ob_start();

        if (function_exists('imagewebp')) {
            $success = imagewebp($canvas, null, 80);
            $extension = 'webp';
        } else {
            $success = imagejpeg($canvas, null, 82);
            $extension = 'jpg';
        }

        $optimizedBinary = ob_get_clean();

        imagedestroy($canvas);

        if (!$success || $optimizedBinary === false || $optimizedBinary === '') {
            throw new RuntimeException(
                'Gagal mengoptimalkan foto profil.'
            );
        }

        $relativePath = sprintf(
            'profiles/user_%d_%d.%s',
            $user->id,
            time(),
            $extension
        );

        Storage::disk('public')->put(
            $relativePath,
            $optimizedBinary
        );

        if (
            !empty($user->foto) &&
            Storage::disk('public')->exists($user->foto)
        ) {
            Storage::disk('public')->delete($user->foto);
        }

        return $relativePath;
    }

    private function fixExifOrientation(
        \GdImage $image,
        UploadedFile $file
    ): \GdImage {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $mime = strtolower((string) $file->getMimeType());

        if (!in_array($mime, ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());

        $orientation = $exif['Orientation'] ?? 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }
}
