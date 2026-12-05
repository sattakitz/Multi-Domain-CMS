<?php

namespace App\Services;

use App\Models\Domain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizationService
{
    /**
     * อัปโหลด ปรับขนาด (ไม่เกิน 1600px) และบีบอัดรูปภาพปก/รูปภาพบทความอัตโนมัติ
     * รองรับทั้งกรณีที่เปิดและไม่ได้เปิด PHP GD extension
     *
     * @return array{path: string, original_name: string, mime_type: string, file_size: int, width: int|null, height: int|null}
     */
    public function uploadAndOptimize(UploadedFile $file, Domain $domain, string $subfolder = 'covers', int $maxWidth = 1600, int $quality = 82): array
    {
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getMimeType() ?: 'image/jpeg';
        $directory = "domains/{$domain->code}/{$subfolder}/" . now()->format('Y/m');
        $baseName = Str::uuid()->toString();

        if (! extension_loaded('gd')) {
            $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $path = $file->storeAs($directory, "{$baseName}.{$extension}", 'public');

            return [
                'path' => $path,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'file_size' => (int) $file->getSize(),
                'width' => null,
                'height' => null,
            ];
        }

        $sourcePath = $file->getRealPath();
        $imageInfo = @getimagesize($sourcePath);

        if (! $imageInfo) {
            $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $path = $file->storeAs($directory, "{$baseName}.{$extension}", 'public');

            return [
                'path' => $path,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'file_size' => (int) $file->getSize(),
                'width' => null,
                'height' => null,
            ];
        }

        [$origWidth, $origHeight, $imageType] = $imageInfo;

        $srcImage = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($sourcePath),
            default => false,
        };

        if (! $srcImage) {
            $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $path = $file->storeAs($directory, "{$baseName}.{$extension}", 'public');

            return [
                'path' => $path,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'file_size' => (int) $file->getSize(),
                'width' => $origWidth,
                'height' => $origHeight,
            ];
        }

        $targetWidth = $origWidth;
        $targetHeight = $origHeight;

        if ($origWidth > $maxWidth) {
            $ratio = $maxWidth / $origWidth;
            $targetWidth = $maxWidth;
            $targetHeight = (int) round($origHeight * $ratio);
        }

        $dstImage = imagecreatetruecolor($targetWidth, $targetHeight);

        // รักษาความโปร่งใสสำหรับ PNG/WebP
        if (in_array($imageType, [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            imagealphablending($dstImage, false);
            imagesavealpha($dstImage, true);
        }

        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $origWidth, $origHeight);

        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($dstImage, null, $quality);
            $outputExtension = 'webp';
            $outputMime = 'image/webp';
        } elseif ($imageType === IMAGETYPE_PNG) {
            imagepng($dstImage, null, 7);
            $outputExtension = 'png';
            $outputMime = 'image/png';
        } else {
            imagejpeg($dstImage, null, $quality);
            $outputExtension = 'jpg';
            $outputMime = 'image/jpeg';
        }
        $binary = (string) ob_get_clean();

        imagedestroy($srcImage);
        imagedestroy($dstImage);

        $targetPath = "{$directory}/{$baseName}.{$outputExtension}";
        Storage::disk('public')->put($targetPath, $binary);

        return [
            'path' => $targetPath,
            'original_name' => $originalName,
            'mime_type' => $outputMime,
            'file_size' => strlen($binary),
            'width' => $targetWidth,
            'height' => $targetHeight,
        ];
    }
}
