<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Form\Type;

use AlexandreBulete\DddMediaBundle\Domain\ValueObject\FileFacts;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryInput;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;

/**
 * Several pictures for a record, in order: the ones it shows (described,
 * moved by their position, taken off), and files to add at the end. Its data
 * is a GalleryInput, from Galleries::input(); Galleries::save() applies it.
 */
final class MediaGalleryType extends AbstractType
{
    public function __construct(
        #[Autowire(param: 'media.max_size')]
        private readonly string $maxSize,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $maxSize = $options['max_size'];
        \assert(is_string($maxSize));

        $builder
            ->add('items', CollectionType::class, [
                'entry_type' => GalleryItemType::class,
                'entry_options' => ['label' => false],
                'label' => false,
            ])
            ->add('uploads', FileType::class, [
                'label' => 'media.gallery.add',
                'help' => 'media.gallery.add_help',
                'multiple' => true,
                'required' => false,
                'attr' => ['accept' => implode(',', array_keys(FileFacts::ACCEPTED_TYPES))],
                'constraints' => [new All([
                    new File(maxSize: $maxSize, mimeTypes: array_keys(FileFacts::ACCEPTED_TYPES), mimeTypesMessage: 'media.file.type'),
                ])],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GalleryInput::class,
            'max_size' => $this->maxSize,
        ]);
        $resolver->setAllowedTypes('max_size', 'string');
    }
}
