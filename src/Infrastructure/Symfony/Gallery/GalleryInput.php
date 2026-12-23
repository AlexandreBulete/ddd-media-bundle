<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * What a gallery field edits: the pictures a record shows, in order, and the
 * files sent to join them. Built by Galleries::input(), saved by
 * Galleries::save().
 */
final class GalleryInput
{
    /**
     * @param list<GalleryItem>  $items
     * @param list<UploadedFile> $uploads
     */
    public function __construct(
        public array $items = [],
        public array $uploads = [],
    ) {}
}
