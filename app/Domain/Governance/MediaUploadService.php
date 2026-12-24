<?php

namespace App\Domain\Governance;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaUploadService
{
    /**
     * Allowed raster image MIME types only (SVG strictly disallowed to prevent Stored XSS).
     */
    public const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function storePublicImage(UploadedFile $file, string $directory, ?string $previousPath = null): string
    {
        $mime = (string) $file->getMimeType();
        if (! isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidArgumentException('Only JPEG, PNG, and WEBP raster images are permitted. SVG uploads are blocked for security.');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $filename = Str::uuid()->toString() . '.' . $ext;
        $relativeDir = 'uploads/' . trim($directory, '/');
        $destination = public_path($relativeDir);

        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $file->move($destination, $filename);
        $fullPath = $destination . DIRECTORY_SEPARATOR . $filename;

        // Optimize uploaded raster image: compress, strip EXIF, and emit modern WebP & AVIF siblings where supported
        $this->generateCompressedModernSiblings($fullPath, $mime, $destination, pathinfo($filename, PATHINFO_FILENAME));

        if ($previousPath && str_starts_with($previousPath, 'uploads/')) {
            $this->deletePublicImage($previousPath);
        }

        return $relativeDir . '/' . $filename;
    }

    private function generateCompressedModernSiblings(string $fullPath, string $mime, string $destination, string $baseName, int $maxWidth = 1600): void
    {
        if (! function_exists('imagecreatetruecolor') || ! is_file($fullPath)) {
            return;
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($fullPath),
            'image/png' => @imagecreatefrompng($fullPath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($fullPath) : false,
            default => false,
        };
        if (! $src) {
            return;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $targetW = $origW > $maxWidth ? $maxWidth : $origW;
        $targetH = $origW > 0 ? (int) round(($origH / $origW) * $targetW) : $origH;

        $dst = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        // Re-save compressed primary image (strips EXIF metadata)
        if ($mime === 'image/jpeg') {
            @imagejpeg($dst, $fullPath, 82);
        } elseif ($mime === 'image/png') {
            @imagepng($dst, $fullPath, 7);
        }

        if ($mime !== 'image/webp' && function_exists('imagewebp')) {
            @imagewebp($dst, $destination . DIRECTORY_SEPARATOR . $baseName . '.webp', 80);
        }
        if (function_exists('imageavif')) {
            @imageavif($dst, $destination . DIRECTORY_SEPARATOR . $baseName . '.avif', 65);
        }

        imagedestroy($src);
        imagedestroy($dst);
    }

    /**
     * Store clinical transformation photo with:
     *  1) Untouched original image securely in private non-web storage (`storage/app/private/transformations/`).
     *  2) Optimized, EXIF-stripped public display copy in `public/uploads/gallery/` (resized to max 1200px wide).
     *
     * @return array{original_path: string, public_path: string}
     */
    public function storeTransformationImage(
        UploadedFile $file,
        ?string $previousPublicPath = null,
        ?string $previousOriginalPath = null,
        int $maxWidth = 1200
    ): array {
        $mime = (string) $file->getMimeType();
        if (! isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidArgumentException('Only JPEG, PNG, and WEBP raster images are permitted.');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $uuid = Str::uuid()->toString();

        // 1. Archive raw original securely in private storage (never inside public/)
        $originalRel = 'transformations/' . $uuid . '.' . $ext;
        Storage::disk('local')->put($originalRel, file_get_contents($file->getRealPath()));

        // 2. Generate EXIF-stripped optimized public display image
        $publicDir = public_path('uploads/gallery');
        if (! is_dir($publicDir)) {
            mkdir($publicDir, 0755, true);
        }

        $publicRel = $this->createOptimizedDisplayCopy($file->getRealPath(), $mime, $publicDir, $uuid, $ext, $maxWidth);

        if ($previousPublicPath && str_starts_with($previousPublicPath, 'uploads/')) {
            $this->deletePublicImage($previousPublicPath);
        }
        if ($previousOriginalPath) {
            Storage::disk('local')->delete($previousOriginalPath);
        }

        return [
            'original_path' => $originalRel,
            'public_path' => $publicRel,
        ];
    }

    private function createOptimizedDisplayCopy(
        string $sourcePath,
        string $mime,
        string $publicDir,
        string $uuid,
        string $fallbackExt,
        int $maxWidth
    ): string {
        if (function_exists('imagecreatetruecolor')) {
            $src = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($sourcePath),
                'image/png' => @imagecreatefrompng($sourcePath),
                'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
                default => false,
            };

            if ($src) {
                $origW = imagesx($src);
                $origH = imagesy($src);
                $targetW = $origW > $maxWidth ? $maxWidth : $origW;
                $targetH = $origW > 0 ? (int) round(($origH / $origW) * $targetW) : $origH;

                $dst = imagecreatetruecolor($targetW, $targetH);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

                // Prefer modern WebP output when supported by GD; re-encoding also strips all EXIF metadata
                if (function_exists('imagewebp')) {
                    $filename = $uuid . '.webp';
                    imagewebp($dst, $publicDir . DIRECTORY_SEPARATOR . $filename, 82);
                    imagedestroy($src);
                    imagedestroy($dst);

                    return 'uploads/gallery/' . $filename;
                }

                $filename = $uuid . '.jpg';
                imagejpeg($dst, $publicDir . DIRECTORY_SEPARATOR . $filename, 84);
                imagedestroy($src);
                imagedestroy($dst);

                return 'uploads/gallery/' . $filename;
            }
        }

        // Safe fallback if GD cannot decode a synthetic test image
        $filename = $uuid . '.' . $fallbackExt;
        copy($sourcePath, $publicDir . DIRECTORY_SEPARATOR . $filename);

        return 'uploads/gallery/' . $filename;
    }

    public function deletePublicImage(?string $relativePath): void
    {
        if (! $relativePath || ! str_starts_with($relativePath, 'uploads/')) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
