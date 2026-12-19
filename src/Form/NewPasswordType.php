<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class NewPasswordType extends AbstractType
{
    public function getParent(): string
    {
        return RepeatedType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'type' => PasswordType::class,
            'mapped' => false,
            'first_options' => ['label' => 'Hasło *'],
            'second_options' => ['label' => 'Powtórz hasło *'],
            'options' => ['attr' => ['autocomplete' => 'new-password']],
            'invalid_message' => 'Hasła muszą być takie same.',
            'constraints' => [
                new Assert\NotBlank(message: 'Podaj hasło.'),
                new Assert\Length(min: 8, minMessage: 'Hasło musi mieć co najmniej 8 znaków.'),
                new Assert\Length(max: 72, maxMessage: 'To hasło jest za długie.', countUnit: Assert\Length::COUNT_BYTES),
                new Assert\Regex(pattern: '/\p{Lu}/u', message: 'Dodaj co najmniej jedną dużą literę.'),
                new Assert\Regex(pattern: '/[0-9].*[0-9]/s', message: 'Dodaj co najmniej dwie cyfry.'),
                new Assert\Regex(pattern: '/[\p{P}\p{S}]/u', message: 'Dodaj co najmniej jeden znak specjalny.'),
            ],
        ]);
    }
}
