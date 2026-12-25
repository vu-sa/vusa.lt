<?php

namespace App\Actions\Files;

use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BuildFileArchive
{
    /**
     * Writes a temporary zip of stored files and returns its absolute path; the caller deletes it.
     *
     * @param  list<string>  $paths  authorized storage paths of existing files
     */
    public static function execute(array $paths): string
    {
        $archivePath = tempnam(sys_get_temp_dir(), 'files-zip-');
        $zip = new ZipArchive;

        if ($archivePath === false || $zip->open($archivePath, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the archive');
        }

        $used = [];
        foreach ($paths as $path) {
            $name = self::uniqueName(basename($path), $used);
            // Photos and PDFs are compressed already, so squeezing them again only costs time.
            if (! $zip->addFile(Storage::path($path), $name) || ! $zip->setCompressionName($name, ZipArchive::CM_STORE)) {
                $zip->close();
                @unlink($archivePath);

                throw new \RuntimeException('Could not add a file to the archive');
            }
        }

        if (! $zip->close()) {
            @unlink($archivePath);

            throw new \RuntimeException('Could not write the archive');
        }

        return $archivePath;
    }

    /**
     * Search results can hold two files of one name, and Windows treats `A.pdf` and `a.pdf` as one.
     *
     * @param  array<string, true>  $used
     */
    private static function uniqueName(string $name, array &$used): string
    {
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $suffix = $extension === '' ? '' : '.'.$extension;
        $base = substr($name, 0, strlen($name) - strlen($suffix));

        for ($candidate = $name, $number = 2; isset($used[mb_strtolower($candidate)]); $number++) {
            $candidate = "{$base} ({$number}){$suffix}";
        }
        $used[mb_strtolower($candidate)] = true;

        return $candidate;
    }
}
