<?php

namespace App\Form;

use App\Entity\Series;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;

class SeriesType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nazwa serii (opcjonalnie)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'np. Spacer, Bieganie',
                ],
            ])
            ->add('unit', TextType::class, [
                'label' => 'Jednostka pomiaru',
                'attr' => [
                    'placeholder' => 'np. kg, cm, m, min, szt',
                ],
            ])
                ->add('goalTargetValue', NumberType::class, [
                    'label' => 'Wartość końcowa celu (opcjonalnie)',
                    'mapped' => false,
                    'required' => false,
                ])
                ->add('goalTargetDate', DateType::class, [
                    'label' => 'Oczekiwana data spełnienia celu (opcjonalnie)',
                    'widget' => 'single_text',
                    'input' => 'datetime_immutable',
                    'mapped' => false,
                    'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Series::class,
        ]);
    }
}
