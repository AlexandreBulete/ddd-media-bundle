<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMediaBundle\Tests\Unit\Infrastructure;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddMediaBundle\Application\Command\DescribeMedia\DescribeMediaCommand;
use AlexandreBulete\DddMediaBundle\Application\Command\RemoveMedia\RemoveMediaCommand;
use AlexandreBulete\DddMediaBundle\Application\Command\UploadMedia\UploadMediaCommand;
use AlexandreBulete\DddMediaBundle\Domain\Model\Media;
use AlexandreBulete\DddMediaBundle\Domain\ValueObject\FileFacts;
use AlexandreBulete\DddMediaBundle\Domain\ValueObject\MediaId;
use AlexandreBulete\DddMediaBundle\Infrastructure\Imagine\MediaUrls;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\AttachedMedia;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\Galleries;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryInput;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryItem;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class GalleriesTest extends TestCase
{
    #[Test]
    public function the_input_lists_the_pictures_in_order_without_the_missing_ones(): void
    {
        [$first, $second] = [$this->media('A first'), $this->media(null)];
        $galleries = $this->galleries(new GalleryBus(), [$second, $first]);

        $input = $galleries->input([(string) $first->id, MediaId::generate(), $second->id]);

        self::assertSame([(string) $first->id, (string) $second->id], array_map(static fn (GalleryItem $i): string => $i->id, $input->items));
        self::assertSame([1, 2], array_map(static fn (GalleryItem $i): int => $i->position, $input->items));
        self::assertSame('A first', $input->items[0]->alt);
        self::assertSame('A first', $input->items[0]->originalAlt);
    }

    #[Test]
    public function saving_orders_by_position_and_appends_the_uploads(): void
    {
        $bus = new GalleryBus();
        [$a, $b, $c] = [MediaId::generate(), MediaId::generate(), MediaId::generate()];
        $file = new UploadedFile(__DIR__ . '/../../Fixture/files/red-3x2.png', 'new.png', 'image/png', null, true);

        $change = $this->galleries($bus)->save(new GalleryInput([
            new GalleryItem((string) $a, null, 3),
            new GalleryItem((string) $b, null, 1),
            new GalleryItem((string) $c, null, 1),
        ], [$file]));

        $upload = $bus->dispatched[0];
        self::assertInstanceOf(UploadMediaCommand::class, $upload);
        self::assertSame([(string) $b, (string) $c, (string) $a, (string) $upload->id], array_map(strval(...), $change->ids));
        self::assertSame([], $change->takenOff);
    }

    #[Test]
    public function saving_describes_only_a_changed_picture(): void
    {
        $bus = new GalleryBus();
        [$same, $changed] = [MediaId::generate(), MediaId::generate()];

        $this->galleries($bus)->save(new GalleryInput([
            new GalleryItem((string) $same, ' Kept ', 1, originalAlt: 'Kept'),
            new GalleryItem((string) $changed, '', 2, originalAlt: 'Before'),
        ]));

        self::assertCount(1, $bus->dispatched);
        $describe = $bus->dispatched[0];
        self::assertInstanceOf(DescribeMediaCommand::class, $describe);
        self::assertTrue($changed->equals($describe->id));
        self::assertNull($describe->alt);
    }

    #[Test]
    public function a_picture_taken_off_is_released_only_on_request(): void
    {
        $bus = new GalleryBus();
        [$kept, $off] = [MediaId::generate(), MediaId::generate()];
        $galleries = $this->galleries($bus);

        $change = $galleries->save(new GalleryInput([
            new GalleryItem((string) $kept, null, 1),
            new GalleryItem((string) $off, 'Changed but removed', 2, remove: true, originalAlt: 'Old'),
        ]));

        self::assertSame([(string) $kept], array_map(strval(...), $change->ids));
        self::assertCount(0, $bus->dispatched);

        $galleries->release($change);
        $remove = $bus->dispatched[0];
        self::assertInstanceOf(RemoveMediaCommand::class, $remove);
        self::assertTrue($off->equals($remove->id));
    }

    /**
     * @param list<Media> $library
     */
    private function galleries(GalleryBus $bus, array $library = []): Galleries
    {
        $cache = self::createStub(CacheManager::class);
        $cache->method('getBrowserPath')->willReturn('/media/cache/thumb.png');

        return new Galleries(new MediaUrls(new LibraryQueries($library), $cache), new AttachedMedia($bus), $bus);
    }

    private function media(?string $alt): Media
    {
        return Media::store(MediaId::generate(), '2026/12/x.png', 'x.png', new FileFacts('image/png', 70, 3, 2), $alt, new \DateTimeImmutable());
    }
}

final class GalleryBus implements CommandBusInterface
{
    /** @var list<CommandInterface<mixed>> */
    public array $dispatched = [];

    public function dispatch(CommandInterface $command): mixed
    {
        $this->dispatched[] = $command;

        // Nothing reads the result here.
        return null; // @phpstan-ignore return.type
    }
}

/**
 * FindMediaByIds over a fixed library: what MediaUrls asks.
 */
final readonly class LibraryQueries implements QueryBusInterface
{
    /**
     * @param list<Media> $library
     */
    public function __construct(
        private array $library,
    ) {}

    public function ask(QueryInterface $query): mixed
    {
        // MediaUrls only asks FindMediaByIds, whose result is a list of Media.
        return $this->library; // @phpstan-ignore return.type
    }
}
