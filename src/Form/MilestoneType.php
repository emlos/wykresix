<?php

namespace App\Form;

use App\Entity\Milestone;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MilestoneType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Nazwa kamienia milowego (opcjonalnie)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'np. Pierwsze 5 km, Połowa celu',
                ],
            ])
            ->add('targetValue', NumberType::class, [
                'label' => 'Wartość / próg kamienia milowego',
                'required' => true,
                'html5' => true,
                'scale' => 2,
                'attr' => [
                    'step' => 'any',
                    'placeholder' => 'np. 5',
                ],
            ])
            ->add('targetDate', DateType::class, [
                'label' => 'Oczekiwana data spełnienia (opcjonalnie)',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Milestone::class,
        ]);
    }
}