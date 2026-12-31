<?php

declare(strict_types=1);

namespace App\Twig\Extension;

use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

final class UiExtension implements ResetInterface
{
    private int $counter = 0;

    /**
     * Gera um id único na página para ligar rótulos e atributos ARIA.
     */
    #[AsTwigFunction('ui_id')]
    public function id(?string $prefix = null): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/i', '-', $prefix ?? 'ui'), '-');

        return $slug.'-'.++$this->counter;
    }

    #[AsTwigFunction('ui_tone_icon')]
    public function toneIcon(string $tone): string
    {
        return match ($tone) {
            'success' => 'heroicons:check-circle',
            'danger' => 'heroicons:x-circle',
            'warning' => 'heroicons:exclamation-triangle',
            default => 'heroicons:information-circle',
        };
    }

    #[AsTwigFunction('ui_initials')]
    public function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, \PREG_SPLIT_NO_EMPTY) ?: ['?'];
        $initials = mb_substr($parts[0], 0, 1);
        if (\count($parts) > 1) {
            $initials .= mb_substr($parts[\count($parts) - 1], 0, 1);
        }

        return mb_strtoupper($initials);
    }

    /**
     * @return list<int|null> páginas visíveis; null representa reticências
     */
    #[AsTwigFunction('ui_pages')]
    public function pages(int $page, int $total): array
    {
        $pages = [];
        $previous = 0;
        for ($i = 1; $i <= $total; ++$i) {
            if (1 !== $i && $i !== $total && abs($i - $page) > 1) {
                continue;
            }
            if ($i - $previous > 1) {
                $pages[] = null;
            }
            $pages[] = $i;
            $previous = $i;
        }

        return $pages;
    }

    public function reset(): void
    {
        $this->counter = 0;
    }
}
