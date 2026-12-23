<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Form\Type;

use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryItem;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * One picture of a gallery: its thumbnail, what it shows, its place, and a
 * box to take it off.
 */
final class GalleryItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
            $item = $event->getData();
            $thumbnail = $item instanceof GalleryItem ? $item->thumbnailUrl : null;
            $event->getForm()
                ->add('alt', TextType::class, [
                    'label' => 'media.alt',
                    'required' => false,
                    'help' => $thumbnail !== null
                        ? sprintf('<img src="%s" alt="" style="display:block;width:112px;height:112px;object-fit:cover;border-radius:6px;margin:8px 0">', htmlspecialchars($thumbnail, \ENT_QUOTES))
                        : null,
                    'help_html' => $thumbnail !== null,
                ])
                ->add('position', IntegerType::class, [
                    'label' => 'media.gallery.position',
                    'attr' => ['min' => 1],
                ])
                ->add('remove', CheckboxType::class, [
                    'label' => 'media.gallery.remove',
                    'required' => false,
                ]);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => GalleryItem::class]);
    }
}
