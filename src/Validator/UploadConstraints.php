<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Image;

/** Single place where upload rules are defined (used by forms and tests). */
final class UploadConstraints
{
    public const PDF_MAX_SIZE = '2M';
    public const IMAGE_MAX_SIZE = '3M';

    public static function pdf(): File
    {
        return new File(
            maxSize: self::PDF_MAX_SIZE,
            mimeTypes: ['application/pdf'],
            maxSizeMessage: 'The file is too large ({{ size }} {{ suffix }}). Maximum allowed: {{ limit }} {{ suffix }}.',
            mimeTypesMessage: 'Please upload a valid PDF file.',
        );
    }

    public static function image(): Image
    {
        return new Image(
            maxSize: self::IMAGE_MAX_SIZE,
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            mimeTypesMessage: 'Please upload a JPG, PNG or WebP image.',
            maxWidth: 6000,
            maxHeight: 6000,
        );
    }
}