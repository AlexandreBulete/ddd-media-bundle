<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery;

use AlexandreBulete\DddMediaBundle\Domain\ValueObject\MediaId;

/**
 * A saved gallery: the ids the record now shows, and the pictures it took
 * off, to release once the record no longer points at them.
 */
final readonly class GalleryChange
{
    /**
     * @param list<MediaId> $ids
     * @param list<MediaId> $takenOff
     */
    public function __construct(
        public array $ids,
        public array $takenOff,
    ) {}
}
