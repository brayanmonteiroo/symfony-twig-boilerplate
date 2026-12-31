<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Domain\Exception\InvalidAvatar;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class AvatarImage
{
    public const int MAX_BYTES = 2_097_152;
    public const int MAX_EDGE = 4096;

    /** @var array<string, string> */
    private const array EXT_BY_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Lê o conteúdo real do arquivo. Nome, extensão e Content-Type do cliente são ignorados.
     *
     * @return array{contents: string, extension: string, mime: string}
     */
    public static function inspect(UploadedFile $file): array
    {
        if (!$file->isValid()) {
            throw new InvalidAvatar();
        }

        $pathname = $file->getPathname();
        $size = $file->getSize();
        if ('' === $pathname || !is_file($pathname) || !\is_int($size) || $size < 1 || $size > self::MAX_BYTES) {
            throw new InvalidAvatar();
        }

        $contents = file_get_contents($pathname);
        if (!\is_string($contents) || '' === $contents || \strlen($contents) > self::MAX_BYTES) {
            throw new InvalidAvatar();
        }

        $finfo = new \finfo(\FILEINFO_MIME_TYPE);
        $detected = $finfo->buffer($contents);
        $image = @getimagesizefromstring($contents);
        if (!\is_string($detected) || !isset(self::EXT_BY_MIME[$detected]) || !\is_array($image)) {
            throw new InvalidAvatar();
        }

        $width = $image[0];
        $height = $image[1];
        if ($image['mime'] !== $detected || $width < 1 || $height < 1 || $width > self::MAX_EDGE || $height > self::MAX_EDGE) {
            throw new InvalidAvatar();
        }

        return [
            'contents' => $contents,
            'extension' => self::EXT_BY_MIME[$detected],
            'mime' => $detected,
        ];
    }
}
