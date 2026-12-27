<?php

namespace App\Support\Media;

final class LegacyImageMetadata
{
    public static function hasExifOrXmp(string $contents): bool
    {
        return match (true) {
            str_starts_with($contents, "\xff\xd8") => self::jpegHasMetadata($contents),
            str_starts_with($contents, "\x89PNG\r\n\x1a\n") => self::pngHasMetadata($contents),
            default => false,
        };
    }

    private static function jpegHasMetadata(string $contents): bool
    {
        $length = strlen($contents);
        for ($offset = 2; $offset + 4 <= $length; $offset += $size) {
            if ($contents[$offset++] !== "\xff") {
                return false;
            }

            $offset += strspn($contents, "\xff", $offset);
            if ($offset + 3 > $length) {
                return false;
            }
            $marker = ord($contents[$offset++]);
            if (in_array($marker, [0xDA, 0xD9], true)) {
                return false;
            }

            $size = unpack('n', $contents, $offset)[1];
            if ($size < 2 || $size > $length - $offset) {
                return false;
            }

            if ($marker === 0xE1) {
                $payload = substr($contents, $offset + 2, $size - 2);
                if (str_starts_with($payload, "Exif\0\0")
                    || str_starts_with($payload, "http://ns.adobe.com/xap/1.0/\0")
                    || str_starts_with($payload, "http://ns.adobe.com/xmp/extension/\0")) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function pngHasMetadata(string $contents): bool
    {
        $length = strlen($contents);
        for ($offset = 8; $offset + 12 <= $length; $offset += $size + 12) {
            $size = unpack('N', $contents, $offset)[1];
            if ($size > $length - $offset - 12) {
                return false;
            }

            $type = substr($contents, $offset + 4, 4);
            if ($type === 'eXIf') {
                return true;
            }

            if (in_array($type, ['iTXt', 'tEXt', 'zTXt'], true)) {
                $keyword = strstr(substr($contents, $offset + 8, min($size, 80)), "\0", true);
                if (in_array($keyword, ['XML:com.adobe.xmp', 'Raw profile type exif', 'Raw profile type xmp'], true)) {
                    return true;
                }
            }
        }

        return false;
    }
}
