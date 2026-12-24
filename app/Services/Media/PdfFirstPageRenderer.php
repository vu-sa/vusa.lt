<?php

namespace App\Services\Media;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Draws a PDF's first page with `pdftoppm`; never Ghostscript or Imagick, which are unsafe on untrusted files.
 */
class PdfFirstPageRenderer
{
    private static bool $loggedMissing = false;

    /**
     * PNG bytes, or null when this machine has no `pdftoppm`.
     *
     * @throws \RuntimeException when the page cannot be drawn
     */
    public function render(string $pdfPath, int $timeout = 30): ?string
    {
        $executable = $this->executable();
        if ($executable === null) {
            if (! self::$loggedMissing) {
                Log::info('pdftoppm is unavailable; skipping PDF previews');
                self::$loggedMissing = true;
            }

            return null;
        }

        $base = tempnam(sys_get_temp_dir(), 'pdf-page-');
        if ($base === false) {
            throw new \RuntimeException('Could not create a temporary file');
        }

        try {
            $process = Process::timeout($timeout)->run([$executable, '-f', '1', '-l', '1', '-r', '72', '-scale-to', '1200', '-png', $pdfPath, $base]);
            $output = (glob($base.'-*.png') ?: [])[0] ?? null;
            if (! $process->successful() || $output === null) {
                throw new \RuntimeException('pdftoppm could not render the first page');
            }
            $image = file_get_contents($output);
            if ($image === false || ! str_starts_with($image, "\x89PNG")) {
                throw new \RuntimeException('pdftoppm did not produce a PNG');
            }

            return $image;
        } finally {
            foreach (glob($base.'-*') ?: [] as $file) {
                @unlink($file);
            }
            @unlink($base);
        }
    }

    protected function executable(): ?string
    {
        return (new ExecutableFinder)->find('pdftoppm');
    }
}
