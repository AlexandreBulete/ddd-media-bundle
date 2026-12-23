<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddMediaBundle\Application\Command\DescribeMedia\DescribeMediaCommand;
use AlexandreBulete\DddMediaBundle\Domain\ValueObject\MediaId;
use AlexandreBulete\DddMediaBundle\Infrastructure\Imagine\MediaUrls;
use AlexandreBulete\DddMediaBundle\Infrastructure\Sylius\Resource\MediaResourceFactory;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\AttachedMedia;

/**
 * Several pictures for one record (a work, a project), in order.
 *
 * The record keeps the list of ids and nothing else, as with a single
 * picture. input() prepares what MediaGalleryType edits; save() applies it
 * (new alternative texts, the new order, the files sent appended at the end)
 * and returns the new list. Once the record points at it, release() lets the
 * pictures taken off go (AttachedMedia::release: a picture still shown
 * elsewhere stays in the library).
 *
 *     $change = $galleries->save($form->gallery);
 *     // … dispatch the record's own command with $change->ids, then:
 *     $galleries->release($change);
 */
final readonly class Galleries
{
    public function __construct(
        private MediaUrls $urls,
        private AttachedMedia $attachedMedia,
        private CommandBusInterface $commandBus,
    ) {}

    /**
     * @param iterable<MediaId|string|\Stringable> $ids the record's pictures, in order
     */
    public function input(iterable $ids): GalleryInput
    {
        $ids = [...$ids];
        $this->urls->preload($ids);

        $items = [];
        foreach ($ids as $id) {
            $media = $this->urls->media($id);
            if ($media === null) {
                continue;
            }
            $items[] = new GalleryItem(
                id: (string) $media->id,
                alt: $media->alt,
                position: count($items) + 1,
                originalAlt: $media->alt,
                thumbnailUrl: $this->urls->url($media, MediaResourceFactory::THUMBNAIL_FILTER),
            );
        }

        return new GalleryInput($items);
    }

    public function save(GalleryInput $input): GalleryChange
    {
        $kept = [];
        $takenOff = [];
        foreach ($input->items as $index => $item) {
            if ($item->remove) {
                $takenOff[] = MediaId::fromString($item->id);
                continue;
            }
            $alt = self::text($item->alt);
            if ($alt !== self::text($item->originalAlt)) {
                $this->commandBus->dispatch(new DescribeMediaCommand(MediaId::fromString($item->id), $alt));
            }
            $kept[] = ['position' => $item->position, 'index' => $index, 'id' => MediaId::fromString($item->id)];
        }

        // By position, then as listed: two equal positions keep their order.
        usort($kept, static fn (array $a, array $b): int => [$a['position'], $a['index']] <=> [$b['position'], $b['index']]);
        $ids = array_column($kept, 'id');

        foreach ($input->uploads as $file) {
            $ids[] = $this->attachedMedia->attach($file);
        }

        return new GalleryChange($ids, $takenOff);
    }

    /**
     * Lets the pictures taken off go. Call it once the record no longer
     * points at them: while it does, the library keeps them. Never fails.
     */
    public function release(GalleryChange $change): void
    {
        foreach ($change->takenOff as $id) {
            $this->attachedMedia->release($id);
        }
    }

    private static function text(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }
}
