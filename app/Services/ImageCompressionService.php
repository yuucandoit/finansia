<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class ImageCompressionService
{
    /**
     * Kompres gambar upload via Python Pillow (jika tersedia) lalu ubah ke Base64 Data URI.
     * Otomatis fallback ke file asli bila proses Python gagal.
     */
    public function toCompressedDataUri(UploadedFile $file, int $quality = 80): string
    {
        $inputPath = $file->getRealPath();
        $mime = $file->getMimeType() ?: 'image/jpeg';
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $fileSize = (int) ($file->getSize() ?: 0);

        // Fast-path: gambar sudah kecil (<= 200 KB), langsung encode tanpa spawn Python
        if ($fileSize > 0 && $fileSize <= 200 * 1024) {
            return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($inputPath));
        }

        // Fast-path in-memory via PHP GD (0ms overhead subprocess)
        $gdResult = $this->compressWithGd($inputPath, $quality, 1280);
        if ($gdResult !== null) {
            return 'data:image/jpeg;base64,' . base64_encode($gdResult);
        }

        $pythonBin = base_path('decoder/.venv/bin/python3');
        $scriptPath = base_path('decoder/compress_image.py');
        $outputPath = storage_path('app/temp_ocr_' . Str::uuid() . '.' . $ext);

        $binaryBytes = null;

        if (file_exists($pythonBin) && file_exists($scriptPath)) {
            try {
                $result = Process::timeout(15)->run([
                    $pythonBin,
                    $scriptPath,
                    $inputPath,
                    $outputPath,
                    (string) $quality,
                ]);

                if ($result->successful() && file_exists($outputPath) && filesize($outputPath) > 0) {
                    $binaryBytes = file_get_contents($outputPath);
                } else {
                    Log::warning('Image compression fallback to original file', [
                        'error' => $result->errorOutput(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Image compression exception: ' . $e->getMessage());
            } finally {
                if (file_exists($outputPath)) {
                    @unlink($outputPath);
                }
            }
        }

        if ($binaryBytes === null) {
            $binaryBytes = file_get_contents($inputPath);
        }

        return 'data:' . $mime . ';base64,' . base64_encode($binaryBytes);
    }

    protected function compressWithGd(string $inputPath, int $quality = 80, int $maxDim = 1280): ?string
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return null;
        }

        $raw = @file_get_contents($inputPath);
        if ($raw === false) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $target = $src;

        if (max($origW, $origH) > $maxDim && $origW > 0 && $origH > 0) {
            $scale = $maxDim / max($origW, $origH);
            $newW = max(1, (int) round($origW * $scale));
            $newH = max(1, (int) round($origH * $scale));
            $resized = imagecreatetruecolor($newW, $newH);
            if ($resized) {
                $white = imagecolorallocate($resized, 255, 255, 255);
                imagefill($resized, 0, 0, $white);
                imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                imagedestroy($src);
                $target = $resized;
            }
        }

        ob_start();
        imagejpeg($target, null, $quality);
        $compressed = ob_get_clean();
        imagedestroy($target);

        if (!is_string($compressed) || $compressed === '' || strlen($compressed) >= strlen($raw)) {
            return null;
        }

        return $compressed;
    }
}