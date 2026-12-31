<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Form;

use App\Identity\Application\Dto\ProfileInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ProfileInput>
 */
final class ProfileFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nome', 'empty_data' => ''])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'empty_data' => ''])
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Senha atual',
                'required' => false,
                'help' => 'Necessária apenas para trocar o e-mail.',
                'attr' => ['autocomplete' => 'current-password'],
            ])
            ->add('avatar', FileType::class, [
                'label' => 'Foto',
                'required' => false,
                'help' => 'JPEG, PNG ou WebP, até 2 MB. Ajuste o recorte circular e salve o perfil para gravar a foto.',
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                    'data-avatar-crop-target' => 'input',
                ],
            ]);

        if ($options['has_avatar']) {
            $builder->add('removeAvatar', CheckboxType::class, [
                'label' => 'Remover foto atual',
                'required' => false,
                'attr' => ['data-ui' => 'checkbox'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProfileInput::class,
            'has_avatar' => false,
        ]);
        $resolver->setAllowedTypes('has_avatar', 'bool');
    }
}
