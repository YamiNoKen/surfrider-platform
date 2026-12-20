<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileStorage
{
    private const PHOTO_MAX_SIDE = 400;

    public function __construct(
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
    }

    /** Stores a PDF in var/uploads/<subDir>/ under a random name. Returns the relative path. */
    public function storePdf(UploadedFile $file, string $subDir): string
    {
        $dir = $this->privateRoot() . '/' . $subDir;
        $this->ensureDir($dir);

        $name = bin2hex(random_bytes(16)) . '.pdf';   // never use the client's filename
        $file->move($dir, $name);

        return $subDir . '/' . $name;
    }

    /** Copies an existing private file into another private folder. */
    public function duplicate(string $relativePath, string $subDir): string
    {
        $dir = $this->privateRoot() . '/' . $subDir;
        $this->ensureDir($dir);

        $name = bin2hex(random_bytes(16)) . '.pdf';
        copy($this->privatePath($relativePath), $dir . '/' . $name);

        return $subDir . '/' . $name;
    }

    /** Resizes (max 400px side) and stores a photo as JPEG in public/uploads/students/photos. */
    public function storePhoto(UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getPathname()));
        if ($source === false) {
            throw new \RuntimeException('Unreadable image.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, self::PHOTO_MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));

        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $dir = $this->projectDir . '/public/uploads/students/photos';
        $this->ensureDir($dir);
        $name = bin2hex(random_bytes(16)) . '.jpg';
        imagejpeg($target, $dir . '/' . $name, 82);

        return 'uploads/students/photos/' . $name;
    }

    public function privatePath(string $relativePath): string
    {
        return $this->privateRoot() . '/' . ltrim($relativePath, '/');
    }

    /** Deletes a stored file (private by default, public for photos). */
    public function remove(?string $relativePath, bool $public = false): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }
        $path = $public
            ? $this->projectDir . '/public/' . $relativePath
            : $this->privatePath($relativePath);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function privateRoot(): string
    {
        return $this->projectDir . '/var/uploads';
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException(sprintf('Cannot create directory "%s".', $dir));
        }
    }
}