<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMediaBundle\Tests\Unit\Infrastructure;

use AlexandreBulete\DddMediaBundle\Domain\ValueObject\MediaId;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Form\Type\MediaGalleryType;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryInput;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryItem;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

final class MediaGalleryTypeTest extends TestCase
{
    private FormFactoryInterface $factory;

    protected function setUp(): void
    {
        $this->factory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addType(new MediaGalleryType('10M'))
            ->getFormFactory();
    }

    #[Test]
    public function a_submission_edits_the_items_in_place(): void
    {
        [$a, $b] = [(string) MediaId::generate(), (string) MediaId::generate()];
        $input = new GalleryInput([
            new GalleryItem($a, 'First', 1, originalAlt: 'First', thumbnailUrl: '/thumb/a.png'),
            new GalleryItem($b, null, 2),
        ]);

        $form = $this->factory->create(MediaGalleryType::class, $input);
        $form->submit([
            'items' => [
                ['alt' => 'First, retold', 'position' => '2'],
                ['alt' => '', 'position' => '1', 'remove' => '1'],
            ],
        ]);

        self::assertTrue($form->isSynchronized());
        self::assertTrue($form->isValid());
        self::assertSame($input, $form->getData());
        self::assertSame([$a, $b], array_map(static fn (GalleryItem $i): string => $i->id, $input->items));
        self::assertSame('First, retold', $input->items[0]->alt);
        self::assertSame(2, $input->items[0]->position);
        self::assertFalse($input->items[0]->remove);
        self::assertTrue($input->items[1]->remove);
        self::assertSame([], $input->uploads);
    }

    #[Test]
    public function each_picture_shows_its_thumbnail(): void
    {
        $form = $this->factory->create(MediaGalleryType::class, new GalleryInput([
            new GalleryItem((string) MediaId::generate(), null, 1, thumbnailUrl: '/thumb/a.png'),
        ]));

        $help = $form->createView()['items'][0]['alt']->vars['help'];
        self::assertIsString($help);
        self::assertStringContainsString('src="/thumb/a.png"', $help);
    }
}
