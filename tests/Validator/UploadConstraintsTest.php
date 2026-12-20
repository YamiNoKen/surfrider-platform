<?php

namespace App\Tests\Validator;

use App\Validator\UploadConstraints;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validation;

class UploadConstraintsTest extends TestCase
{
    private array $tmpFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $file) {
            @unlink($file);
        }
    }

    public function testValidPdfIsAccepted(): void
    {
        $file = $this->makeFile("%PDF-1.4\n1 0 obj\n<< >>\nendobj\ntrailer\n<< >>\n%%EOF", 'cv.pdf');

        $this->assertCount(0, Validation::createValidator()->validate($file, UploadConstraints::pdf()));
    }

    public function testTextFileRenamedAsPdfIsRejected(): void
    {
        $file = $this->makeFile('This is not a PDF at all.', 'fake.pdf');

        $this->assertGreaterThan(0, count(Validation::createValidator()->validate($file, UploadConstraints::pdf())));
    }

    public function testPdfLargerThanLimitIsRejected(): void
    {
        $file = $this->makeFile("%PDF-1.4\n" . str_repeat('A', 2 * 1024 * 1024 + 1024) . "\n%%EOF", 'big.pdf');

        $this->assertGreaterThan(0, count(Validation::createValidator()->validate($file, UploadConstraints::pdf())));
    }

    private function makeFile(string $content, string $clientName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);
        $this->tmpFiles[] = $path;

        return new UploadedFile($path, $clientName, null, null, true);
    }
}