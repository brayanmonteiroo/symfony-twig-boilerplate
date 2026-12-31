<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Form;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * `readonly => true` reaproveita o formulário de edição como tela de visualização.
 */
final class ReadonlyFormExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['readonly' => false]);
        $resolver->setAllowedTypes('readonly', 'bool');
        $resolver->setNormalizer('disabled', static fn (OptionsResolver $r, bool $value): bool => $value || $r['readonly']);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['readonly'] = $options['readonly'] || ($view->parent?->vars['readonly'] ?? false);
        if ($view->vars['readonly']) {
            $view->vars['required'] = false;
            $view->vars['help'] = null;
        }
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if (!($view->vars['expanded'] ?? false)) {
            return;
        }

        $groups = [];
        foreach ($view->vars['choices'] as $group) {
            if ($group instanceof ChoiceGroupView) {
                $groups[] = ['label' => $group->label, 'values' => array_map(static fn ($c): string => $c->value, array_values($group->choices))];
            }
        }
        $view->vars['choice_groups'] = $groups;
    }
}
