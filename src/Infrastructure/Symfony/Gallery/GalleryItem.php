<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery;

/**
 * One picture of a gallery, as its form edits it: kept or removed, moved,
 * described.
 */
final class GalleryItem
{
    public function __construct(
        public readonly string $id,
        public ?string $alt,
        public int $position,
        public bool $remove = false,
        /** The alternative text before the form: describing again only on change. */
        public readonly ?string $originalAlt = null,
        /** For the form alone: a small copy of the picture. */
        public readonly ?string $thumbnailUrl = null,
    ) {}
}
