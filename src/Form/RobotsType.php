<?php

namespace Hgabka\SeoBundle\Form;

use Hgabka\SeoBundle\Entity\Robots;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * SeoType.
 */
class RobotsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('robotsTxt', TextareaType::class, [
            'label' => 'robots.txt',
            'attr' => [
                'rows' => 15,
            ],
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'hgabkaseobundle_settings_form_type';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Robots::class,
        ]);
    }
}
