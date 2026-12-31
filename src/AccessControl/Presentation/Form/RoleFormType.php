<?php

declare(strict_types=1);

namespace App\AccessControl\Presentation\Form;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\Dto\RoleInput;
use App\AccessControl\Application\PermissionDirectory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<RoleInput>
 */
final class RoleFormType extends AbstractType
{
    public function __construct(
        private readonly PermissionDirectory $permissions,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Identificador (slug)',
                'help' => 'Ex.: editor, finance. Usado como ROLE_EDITOR.',
                'empty_data' => '',
            ])
            ->add('label', TextType::class, ['label' => 'Rótulo', 'empty_data' => ''])
            ->add('permissions', ChoiceType::class, [
                'choices' => $this->permissions->groupedChoices($options['readonly'] ? Actor::system() : $options['actor']),
                'multiple' => true,
                'expanded' => true,
                'label' => 'Permissões',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => RoleInput::class, 'actor' => null]);
        $resolver->setAllowedTypes('actor', Actor::class);
    }
}
