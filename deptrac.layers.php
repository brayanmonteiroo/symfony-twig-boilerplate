<?php

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\BoolConfig;
use Deptrac\Deptrac\Contract\Config\Collector\ClassLikeConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

/*
 * Direção das dependências entre camadas, válida para todos os módulos.
 */
return static function (DeptracConfig $config): void {
    $layer = static fn (string $name): ClassLikeConfig => ClassLikeConfig::create('^App.(?!Shared.)\\w+.'.$name.'..*');

    // Entidades apontam para o repositório Doctrine no mapeamento.
    $persistence = Layer::withName('Persistence')->collectors($layer('Infrastructure.Persistence'));
    $domain = Layer::withName('Domain')->collectors($layer('Domain'));
    $application = Layer::withName('Application')->collectors($layer('Application'));
    $infrastructure = Layer::withName('Infrastructure')->collectors(BoolConfig::create([$layer('Infrastructure')], [$layer('Infrastructure.Persistence')]));
    $presentation = Layer::withName('Presentation')->collectors($layer('Presentation'));
    $web = Layer::withName('Web')->collectors(
        ClassLikeConfig::create('^Symfony.Component.(HttpFoundation|Form)..*'),
        ClassLikeConfig::create('^Twig..*'),
    );

    $config
        ->paths('./src')
        ->excludeFiles('#DataFixtures#', '#Kernel\.php#')
        ->cacheFile('./var/.deptrac.layers.cache')
        ->layers($domain, $application, $infrastructure, $persistence, $presentation, $web)
        ->rulesets(
            Ruleset::forLayer($domain)->accesses($persistence),
            Ruleset::forLayer($application)->accesses($domain, $persistence, $web),
            Ruleset::forLayer($infrastructure)->accesses($domain, $application, $persistence, $web),
            Ruleset::forLayer($persistence)->accesses($domain, $application, $infrastructure),
            Ruleset::forLayer($presentation)->accesses($domain, $application, $infrastructure, $persistence, $web),
        );
};
