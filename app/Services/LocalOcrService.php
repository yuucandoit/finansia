<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class LocalOcrService
{
    public function findTesseractBinary(): ?string
    {
        $configured = config('services.tesseract_path', env('TESSERACT_PATH'));
        if ($configured && is_executable($configured)) {
            return $configured;
        }

        foreach (['/opt/homebrew/bin/tesseract', '/usr/local/bin/tesseract', '/usr/bin/tesseract'] as $candidate) {
            if (file_exists($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Ekstrak teks dari file gambar menggunakan Tesseract OCR lokal.
     */
    public function extractText(string $imagePath): ?string
    {
        $binary = $this->findTesseractBinary();
        if (!$binary || !file_exists($imagePath)) {
            return null;
        }

        foreach (['ind+eng', 'eng'] as $lang) {
            try {
                $result = Process::timeout(10)->run([
                    $binary,
                    $imagePath,
                    'stdout',
                    '-l',
                    $lang,
                    '--psm',
                    '6',
                ]);

                if ($result->successful()) {
                    $text = trim(preg_replace('/[ \t]+/', ' ', (string) $result->output()));
                    if (mb_strlen($text, 'UTF-8') >= 10) {
                        return $text;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Tesseract OCR error: ' . $e->getMessage());
            }
        }

        return null;
    }
}
