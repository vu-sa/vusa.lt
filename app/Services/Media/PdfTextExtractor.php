<?php

namespace App\Services\Media;

use App\Exceptions\PdfTextExtractorUnavailableException;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Extracts a PDF's text layer with `pdftotext` (no OCR).
 */
class PdfTextExtractor
{
    public const int MAX_CHARACTERS = 100_000;

    /**
     * Squished valid UTF-8 text capped at {@see self::MAX_CHARACTERS}, or '' when the PDF has no text layer.
     *
     * @throws PdfTextExtractorUnavailableException when `pdftotext` is missing on this machine
     * @throws \RuntimeException when extraction fails
     */
    public function extract(string $pdfPath, int $timeout = 30): string
    {
        $executable = $this->executable();

        if ($executable === null) {
            throw new PdfTextExtractorUnavailableException('pdftotext binary is not available on this machine');
        }

        if (! is_file($pdfPath)) {
            throw new \RuntimeException('PDF file does not exist for text extraction');
        }

        $outputPath = tempnam(sys_get_temp_dir(), 'pdf-text-');

        if ($outputPath === false) {
            throw new \RuntimeException('Could not create a temporary file');
        }

        try {
            $process = Process::timeout($timeout)->run([$executable, '-enc', 'UTF-8', '-q', $pdfPath, $outputPath]);

            if (! $process->successful()) {
                $detail = trim($process->errorOutput());

                throw new \RuntimeException('pdftotext failed'.($detail !== '' ? ': '.$detail : ' with exit code '.$process->exitCode()));
            }

            $raw = file_get_contents($outputPath);

            if ($raw === false) {
                throw new \RuntimeException('Could not read pdftotext output');
            }

            return $this->normalize($raw);
        } finally {
            @unlink($outputPath);
        }
    }

    protected function executable(): ?string
    {
        return (new ExecutableFinder)->find('pdftotext');
    }

    private function normalize(string $raw): string
    {
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $raw);
            $raw = $converted !== false ? $converted : mb_scrub($raw, 'UTF-8');
        }

        // Strip NUL, form feeds (inserted between pages by pdftotext) and other C0 control bytes.
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $raw) ?? $raw;
        $squished = Str::squish($cleaned);

        if ($squished === '') {
            return '';
        }

        if (mb_strlen($squished, 'UTF-8') > self::MAX_CHARACTERS) {
            $squished = rtrim(mb_substr($squished, 0, self::MAX_CHARACTERS, 'UTF-8'));
        }

        return $squished;
    }
}
