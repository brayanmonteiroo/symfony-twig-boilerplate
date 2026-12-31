<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Form;

use App\AccessControl\Application\RoleDirectory;
use App\Identity\Application\Dto\UserInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<UserInput>
 */
final class UserFormType extends AbstractType
{
    public function __construct(
        private readonly RoleDirectory $roles,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = (bool) $options['is_edit'];

        $builder
            ->add('name', TextType::class, ['label' => 'Nome', 'empty_data' => ''])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'empty_data' => ''])
            ->add('plainPassword', PasswordType::class, [
                'label' => $isEdit ? 'Nova senha (opcional)' : 'Senha',
                'required' => !$isEdit,
            ])
            ->add('isActive', CheckboxType::class, ['label' => 'Ativo', 'required' => false])
            ->add('isVerified', CheckboxType::class, ['label' => 'E-mail verificado', 'required' => false])
            ->add('sendVerification', CheckboxType::class, ['label' => 'Enviar e-mail de verificação', 'required' => false])
            ->add('userRoles', ChoiceType::class, [
                'choices' => $this->roles->choices(),
                'multiple' => true,
                'expanded' => true,
                'label' => 'Papéis',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserInput::class,
            'is_edit' => false,
        ]);

        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
