<?php

declare(strict_types=1);

namespace App\AccessControl\Presentation\Form;

use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

final class RoleFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Identificador (slug)',
                'help' => 'Ex.: editor, finance. Usado como ROLE_EDITOR.',
                'constraints' => [
                    new NotBlank(message: 'Informe o identificador.'),
                    new Regex(
                        pattern: '/^[a-z0-9_]+$/',
                        message: 'Use apenas letras minúsculas, números e underscore.',
                    ),
                ],
            ])
            ->add('label', TextType::class, [
                'label' => 'Rótulo',
                'constraints' => [new NotBlank(message: 'Informe o rótulo.')],
            ])
            ->add('permissions', EntityType::class, [
                'class' => Permission::class,
                'choice_label' => 'label',
                'choice_value' => 'id',
                'group_by' => static function (Permission $permission): string {
                    $parts = explode('.', $permission->getName(), 2);

                    return $parts[0] ?? 'outros';
                },
                'multiple' => true,
                'expanded' => true,
                'label' => 'Permissões',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Role::class,
        ]);
    }
}
