<?php

namespace App\Capture\Storage;

use App\Models\Attachment;
use App\Models\User;
use App\Models\Workspace;
use finfo;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AttachmentStorage
{
    private const MAX_LONG_EDGE = 1600;

    private const THUMB_LONG_EDGE = 320;

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Validate, strip EXIF/GPS, downscale, thumbnail, and store receipt image bytes privately.
     *
     * @throws ValidationException
     */
    public function storeFromBytes(
        Workspace $workspace,
        ?User $user,
        string $bytes,
        ?string $filename = null,
        ?int $retentionDays = null,
    ): Attachment {
        $maxBytes = (int) config('capture.ocr.max_image_mb', 10) * 1024 * 1024;
        $size = strlen($bytes);

        if ($size === 0) {
            throw ValidationException::withMessages([
                'image' => 'Berkas gambar kosong.',
            ]);
        }

        if ($size > $maxBytes) {
            throw ValidationException::withMessages([
                'image' => 'Ukuran gambar terlalu besar (maksimal '.config('capture.ocr.max_image_mb', 10).' MB).',
            ]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->buffer($bytes);
        $mime = is_string($detectedMime) ? $detectedMime : 'application/octet-stream';

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'image' => 'Format gambar tidak didukung. Gunakan JPG, PNG, atau WebP.',
            ]);
        }

        $sourceImage = @imagecreatefromstring($bytes);
        if (! $sourceImage instanceof GdImage) {
            throw ValidationException::withMessages([
                'image' => 'Berkas gambar rusak atau tidak valid.',
            ]);
        }

        try {
            $origWidth = imagesx($sourceImage);
            $origHeight = imagesy($sourceImage);

            $mainImage = $this->resizeToMaxEdge($sourceImage, $origWidth, $origHeight, self::MAX_LONG_EDGE);
            $mainWidth = imagesx($mainImage);
            $mainHeight = imagesy($mainImage);
            $mainBytes = $this->encodeJpeg($mainImage, 88);

            if ($mainImage !== $sourceImage) {
                imagedestroy($mainImage);
            }

            $thumbImage = $this->resizeToMaxEdge($sourceImage, $origWidth, $origHeight, self::THUMB_LONG_EDGE);
            $thumbBytes = $this->encodeJpeg($thumbImage, 80);

            if ($thumbImage !== $sourceImage) {
                imagedestroy($thumbImage);
            }
        } finally {
            imagedestroy($sourceImage);
        }

        $uuid = (string) Str::uuid();
        $baseDir = "private/receipts/{$workspace->id}";
        $mainPath = "{$baseDir}/{$uuid}.jpg";
        $thumbPath = "{$baseDir}/thumbs/{$uuid}.jpg";

        $disk = Storage::disk('local');
        $disk->put($mainPath, $mainBytes);
        $disk->put($thumbPath, $thumbBytes);

        $days = $retentionDays ?? (int) config('capture.retention_days_default', 30);
        $expiresAt = $days > 0 ? now()->addDays($days) : now()->addDays(30);

        return Attachment::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user?->id,
            'disk' => 'local',
            'path' => $mainPath,
            'thumb_path' => $thumbPath,
            'mime' => 'image/jpeg',
            'size' => strlen($mainBytes),
            'sha256' => hash('sha256', $bytes),
            'width' => $mainWidth,
            'height' => $mainHeight,
            'expires_at' => $expiresAt,
        ]);
    }

    public function deleteFiles(Attachment $attachment): void
    {
        $disk = Storage::disk($attachment->disk);
        if ($attachment->path !== '' && $disk->exists($attachment->path)) {
            $disk->delete($attachment->path);
        }
        if ($attachment->thumb_path !== null && $attachment->thumb_path !== '' && $disk->exists($attachment->thumb_path)) {
            $disk->delete($attachment->thumb_path);
        }
        $attachment->delete();
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     * @param  int<1, max>  $maxEdge
     */
    private function resizeToMaxEdge(GdImage $source, int $width, int $height, int $maxEdge): GdImage
    {
        $longEdge = max($width, $height);
        if ($longEdge <= $maxEdge) {
            // Re-draw onto a fresh canvas to guarantee EXIF/metadata removal
            $canvas = imagecreatetruecolor($width, $height);
            if ($canvas === false) {
                return $source;
            }
            $white = imagecolorallocate($canvas, 255, 255, 255);
            if ($white !== false) {
                imagefill($canvas, 0, 0, $white);
            }
            imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

            return $canvas;
        }

        $scale = $maxEdge / $longEdge;
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        if ($canvas === false) {
            return $source;
        }
        $white = imagecolorallocate($canvas, 255, 255, 255);
        if ($white !== false) {
            imagefill($canvas, 0, 0, $white);
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    private function encodeJpeg(GdImage $image, int $quality): string
    {
        ob_start();
        imagejpeg($image, null, $quality);
        $data = ob_get_clean();

        return is_string($data) ? $data : '';
    }
}
