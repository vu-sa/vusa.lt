<?php

namespace App\Support\Media;

final readonly class WebpMetadata
{
    /** @param list<array{type: string, offset: int, size: int, length: int}> $chunks */
    private function __construct(private string $contents, private array $chunks) {}

    public static function strip(string $contents): string
    {
        return self::inspect($contents)?->withoutMetadata() ?? $contents;
    }

    public static function inspect(string $contents): ?self
    {
        $length = strlen($contents);
        if ($length < 20 || ! str_starts_with($contents, 'RIFF') || substr($contents, 8, 4) !== 'WEBP'
            || unpack('V', $contents, 4)[1] !== $length - 8) {
            return null;
        }

        $chunks = [];
        for ($offset = 12; $offset < $length; $offset += $chunkLength) {
            if ($length - $offset < 8) {
                return null;
            }

            $type = substr($contents, $offset, 4);
            $size = unpack('V', $contents, $offset + 4)[1];
            $chunkLength = 8 + $size + ($size % 2);
            if ($chunkLength > $length - $offset || ($size % 2 && $contents[$offset + $chunkLength - 1] !== "\0")) {
                return null;
            }

            if ($type === 'VP8X' && ($offset !== 12 || $size !== 10)) {
                return null;
            }

            $chunks[] = ['type' => $type, 'offset' => $offset, 'size' => $size, 'length' => $chunkLength];
        }

        // A bare VP8X header has dimensions but no picture.
        $hasPicture = array_intersect(array_column($chunks, 'type'), ['VP8 ', 'VP8L', 'ANMF']) !== [];

        return $hasPicture && @getimagesizefromstring($contents) !== false ? new self($contents, $chunks) : null;
    }

    public function withoutMetadata(): string
    {
        $body = 'WEBP';

        foreach ($this->chunks as $chunk) {
            if (in_array($chunk['type'], ['EXIF', 'XMP '], true)) {
                continue;
            }

            $bytes = substr($this->contents, $chunk['offset'], $chunk['length']);
            if ($chunk['type'] === 'VP8X') {
                $bytes[8] = chr(ord($bytes[8]) & ~0x0C);
            }
            $body .= $bytes;
        }

        return 'RIFF'.pack('V', strlen($body)).$body;
    }

    public function orientation(): int
    {
        foreach ($this->chunks as $chunk) {
            if ($chunk['type'] === 'EXIF') {
                $orientation = self::tiffOrientation(substr($this->contents, $chunk['offset'] + 8, $chunk['size']));
                if ($orientation !== 1) {
                    return $orientation;
                }
            }
        }

        return 1;
    }

    private static function tiffOrientation(string $exif): int
    {
        $tiff = str_starts_with($exif, "Exif\0\0") ? substr($exif, 6) : $exif;
        $short = match (substr($tiff, 0, 4)) {
            "II\x2a\0" => 'v',
            "MM\0\x2a" => 'n',
            default => null,
        };
        $length = strlen($tiff);
        if ($short === null || $length < 8) {
            return 1;
        }

        $long = $short === 'v' ? 'V' : 'N';
        $ifd = unpack($long, $tiff, 4)[1];
        if ($ifd < 8 || $ifd > $length - 2) {
            return 1;
        }

        $count = unpack($short, $tiff, $ifd)[1];
        $end = $ifd + 2 + $count * 12;
        if ($end > $length) {
            return 1;
        }

        for ($offset = $ifd + 2; $offset < $end; $offset += 12) {
            // Orientation is one inline SHORT in the primary TIFF directory.
            if (unpack($short, $tiff, $offset)[1] === 0x0112
                && unpack($short, $tiff, $offset + 2)[1] === 3
                && unpack($long, $tiff, $offset + 4)[1] === 1) {
                $value = unpack($short, $tiff, $offset + 8)[1];

                return $value >= 2 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }
}
