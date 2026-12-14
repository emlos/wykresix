<?php

namespace App\Form;

use App\Entity\Measurement;
use App\Entity\Series;
use App\Entity\User;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MeasurementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $options['user'];

        $builder
            ->add('series', EntityType::class, [
                'class' => Series::class,
                'label' => 'Seria pomiarów',
                'choice_label' => static fn (Series $series): string => sprintf(
                    '%s (%s)',
                    $series->getName() ?: 'Seria bez nazwy',
                    $series->getUnit()
                ),
                'query_builder' => static fn (EntityRepository $er) => $er->createQueryBuilder('s')
                    ->where('s.user = :user')
                    ->setParameter('user', $user)
                    ->orderBy('s.name', 'ASC'),
            ])
            ->add('value', NumberType::class, [
                'label' => 'Wartość pomiaru',
                'html5' => true,
                'scale' => 2,
                'attr' => [
                    'step' => 'any',
                    'placeholder' => 'np. 72.5',
                ],
            ])
            ->add('measuredAt', DateTimeType::class, [
                'label' => 'Data i godzina pomiaru',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Measurement::class,
        ]);

        $resolver->setRequired('user');
        $resolver->setAllowedTypes('user', User::class);
    }
}