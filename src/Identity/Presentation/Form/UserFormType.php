<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Form;

use App\AccessControl\Application\Dto\Actor;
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
        $readonly = (bool) $options['readonly'];

        $builder
            ->add('name', TextType::class, ['label' => 'Nome', 'empty_data' => ''])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'empty_data' => '', 'attr' => $isEdit ? ['data-reset-verified-target' => 'email', 'data-action' => 'reset-verified#update'] : []])
            ->add('isActive', CheckboxType::class, ['label' => 'Ativo', 'required' => false])
            ->add('isVerified', CheckboxType::class, ['label' => 'E-mail verificado', 'required' => false, 'attr' => ['data-reset-verified-target' => 'verified'], 'help' => $isEdit ? 'Ao trocar o e-mail, marque de novo apenas se o novo endereço já foi confirmado.' : ''])
            ->add('userRoles', ChoiceType::class, [
                'choices' => $readonly ? $this->roles->allChoices() : $this->roles->choices($options['actor']),
                'multiple' => true,
                'expanded' => true,
                'label' => 'Papéis',
                'required' => false,
            ]);

        if (!$readonly) {
            $builder
                ->add('plainPassword', PasswordType::class, [
                    'label' => $isEdit ? 'Nova senha (opcional)' : 'Senha',
                    'required' => !$isEdit,
                ])
                ->add('sendVerification', CheckboxType::class, ['label' => 'Enviar e-mail de verificação', 'required' => false]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserInput::class,
            'is_edit' => false,
            'actor' => null,
        ]);

        $resolver->setAllowedTypes('is_edit', 'bool');
        $resolver->setAllowedTypes('actor', Actor::class);
    }
}
