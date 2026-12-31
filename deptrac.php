<?php

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\BoolConfig;
use Deptrac\Deptrac\Contract\Config\Collector\ClassLikeConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

/*
 * Fronteiras entre módulos. Cada módulo expõe uma API pública e esconde o resto.
 * Ao criar um módulo, registre-o em $modules.
 */
return static function (DeptracConfig $config): void {
    // O Deptrac descarta barras invertidas, então "." representa o separador de namespace.
    $ns = static fn (string $pattern): ClassLikeConfig => ClassLikeConfig::create('^App.'.str_replace('/', '.', $pattern));

    // módulo => [API pública, módulos cuja API pode usar]
    $modules = [
        'Audit' => ['Application/(AuditRecorder|AuditSummary)$', []],
        'Realtime' => ['(Application/(Dto/.*|RealtimePublisherInterface|TurboStreamPublisher|RealtimeSessions|TopicAuthorizerInterface|RealtimeActionInterface|PresenceReaderInterface|SubscriberProviderInterface)|Domain/(Topic|Exception/.*))$', []],
        'AccessControl' => ['(Application/(Dto/(Actor|RoleListItem)|ActorProviderInterface|PrivilegeGuard|RoleDirectory|AccessControlSummary)|Domain/(RoleName|PermissionHolderInterface|Entity/Role|Exception/.*))$', ['Audit', 'Realtime']],
        'Identity' => ['(Application/IdentitySummary|Domain/Entity/User)$', ['AccessControl', 'Audit', 'Realtime']],
        'AdminShell' => [null, ['AccessControl', 'Audit', 'Identity', 'Realtime']],
    ];

    $shared = Layer::withName('Shared')->collectors($ns('Shared/.*'));
    $ui = Layer::withName('Ui')->collectors($ns('Twig/.*'));

    // Qualquer módulo pode checar permissões.
    $permissions = Layer::withName('Permissions')->collectors($ns('AccessControl/Domain/PermissionName$'));

    $api = [];
    $internal = [];
    foreach ($modules as $name => [$public]) {
        if (null === $public) {
            $internal[$name] = Layer::withName($name)->collectors($ns($name.'/.*'));
            continue;
        }
        $api[$name] = Layer::withName($name.'Api')->collectors($ns($name.'/'.$public));
        $internal[$name] = Layer::withName($name)->collectors(BoolConfig::create([$ns($name.'/.*')], [$ns($name.'/'.$public), $ns('AccessControl/Domain/PermissionName$')]));
    }

    $rules = [Ruleset::forLayer($shared), Ruleset::forLayer($permissions), Ruleset::forLayer($ui)->accesses($shared)];
    foreach ($modules as $name => [, $dependencies]) {
        $allowed = [$shared, $ui, $permissions, ...array_map(static fn (string $d): Layer => $api[$d], $dependencies)];
        if (isset($api[$name])) {
            // Relação bidirecional do Doctrine entre Role e User.
            $relations = 'AccessControl' === $name ? [$api['Identity']] : [];
            $rules[] = Ruleset::forLayer($api[$name])->accesses($internal[$name], ...$allowed, ...$relations);
            $allowed[] = $api[$name];
        }
        $rules[] = Ruleset::forLayer($internal[$name])->accesses(...$allowed);
    }

    $config
        ->paths('./src')
        ->excludeFiles('#DataFixtures#', '#Kernel\.php#')
        ->cacheFile('./var/.deptrac.cache')
        ->layers($shared, $ui, $permissions, ...array_values($api), ...array_values($internal))
        ->rulesets(...$rules);
};
