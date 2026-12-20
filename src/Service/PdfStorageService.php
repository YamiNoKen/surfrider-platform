<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class PdfStorageService
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDirectory
    ) {}

    /** Store a validated PDF and return its public-relative path. */
    public function store(UploadedFile $file, string $category): string
    {
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('The uploaded file is invalid.');
        }
        if ($file->getMimeType() !== 'application/pdf') {
            throw new \InvalidArgumentException('Only PDF files are accepted.');
        }
        if (($file->getSize() ?? 0) > 10 * 1024 * 1024) {
            throw new \InvalidArgumentException('The PDF must not exceed 10 MB.');
        }
        if (!preg_match('/^[a-z0-9_-]+$/i', $category)) {
            throw new \InvalidArgumentException('Invalid upload category.');
        }

        $directory = $this->publicDirectory.'/uploads/'.$category;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create the upload directory.');
        }

        $filename = bin2hex(random_bytes(16)).'.pdf';
        $file->move($directory, $filename);

        return 'uploads/'.$category.'/'.$filename;
    }
}
