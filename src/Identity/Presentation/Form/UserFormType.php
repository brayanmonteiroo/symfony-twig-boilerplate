<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Form;

use App\AccessControl\Domain\Entity\Role;
use App\Identity\Domain\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class UserFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = (bool) $options['is_edit'];

        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome',
                'constraints' => [new NotBlank(message: 'Informe o nome.')],
            ])
            ->add('email', EmailType::class, [
                'label' => 'E-mail',
                'constraints' => [new NotBlank(message: 'Informe o e-mail.')],
            ])
            ->add('plainPassword', PasswordType::class, [
                'label' => $isEdit ? 'Nova senha (opcional)' : 'Senha',
                'mapped' => false,
                'required' => !$isEdit,
                'constraints' => $isEdit ? [
                    new Length(min: 8, max: 4096, minMessage: 'A senha deve ter pelo menos {{ limit }} caracteres.'),
                ] : [
                    new NotBlank(message: 'Informe a senha.'),
                    new Length(min: 8, max: 4096, minMessage: 'A senha deve ter pelo menos {{ limit }} caracteres.'),
                ],
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Ativo',
                'required' => false,
            ])
            ->add('isVerified', CheckboxType::class, [
                'label' => 'E-mail verificado',
                'required' => false,
            ])
            ->add('sendVerification', CheckboxType::class, [
                'label' => 'Enviar e-mail de verificação',
                'mapped' => false,
                'required' => false,
            ])
            ->add('userRoles', EntityType::class, [
                'class' => Role::class,
                'choice_label' => 'label',
                'multiple' => true,
                'expanded' => true,
                'label' => 'Papéis',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'is_edit' => false,
        ]);

        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
