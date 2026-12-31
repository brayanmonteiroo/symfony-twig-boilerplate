<?php

declare(strict_types=1);

namespace App\AdminShell\Presentation\Template;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RangeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends AbstractType<array<string, mixed>>
 */
final class TemplateDemoFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nome do projeto', 'constraints' => [new NotBlank(message: 'Informe o nome do projeto.')]])
            ->add('email', EmailType::class, ['label' => 'E-mail do responsável', 'required' => false])
            ->add('password', PasswordType::class, ['label' => 'Senha de acesso', 'required' => false])
            ->add('team', ChoiceType::class, ['label' => 'Equipe', 'placeholder' => 'Selecione', 'required' => false, 'choices' => ['Produto' => 'product', 'Engenharia' => 'eng', 'Financeiro' => 'fin']])
            ->add('start', DateType::class, ['label' => 'Início', 'widget' => 'single_text', 'required' => false])
            ->add('seats', IntegerType::class, ['label' => 'Participantes', 'required' => false, 'attr' => ['min' => 1]])
            ->add('budget', MoneyType::class, ['label' => 'Orçamento', 'currency' => false, 'required' => false, 'attr' => ['data-prefix' => 'R$']])
            ->add('volume', RangeType::class, ['label' => 'Progresso inicial', 'attr' => ['min' => 0, 'max' => 100]])
            ->add('priority', ChoiceType::class, ['label' => 'Prioridade', 'expanded' => true, 'required' => false, 'placeholder' => false, 'choices' => ['Baixa' => 'low', 'Média' => 'mid', 'Alta' => 'high'], 'attr' => ['data-ui' => 'inline']])
            ->add('tags', ChoiceType::class, ['label' => 'Categorias', 'expanded' => true, 'multiple' => true, 'required' => false, 'choices' => ['Design' => 'design', 'Pesquisa' => 'research', 'Infraestrutura' => 'infra']])
            ->add('description', TextareaType::class, ['label' => 'Descrição', 'required' => false, 'help' => 'Resuma o objetivo em poucas linhas.', 'attr' => ['maxlength' => 200, 'rows' => 3], 'constraints' => [new Length(max: 200)]])
            ->add('attachment', FileType::class, ['label' => 'Anexo', 'required' => false])
            ->add('active', CheckboxType::class, ['label' => 'Projeto ativo', 'required' => false])
            ->add('notify', CheckboxType::class, ['label' => 'Avisar a equipe por e-mail', 'required' => false, 'attr' => ['data-ui' => 'checkbox']]);
    }
}
