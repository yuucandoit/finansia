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
    public function toCompressedDataUri(UploadedFile $file, int $quality = 85): string
    {
        $inputPath = $file->getRealPath();
        $mime = $file->getMimeType() ?: 'image/jpeg';
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');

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
}