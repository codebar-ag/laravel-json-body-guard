<?php

declare(strict_types=1);

arch()->preset()->php();

arch()->preset()->security();

arch('the source uses strict types and final classes')
    ->expect('CodebarAg\LaravelJsonBodyGuard')
    ->toUseStrictTypes()
    ->classes()->toBeFinal();

arch('the guard does not depend on the framework, because it runs before Laravel boots')
    ->expect(['CodebarAg\LaravelJsonBodyGuard\JsonBodyGuard', 'CodebarAg\LaravelJsonBodyGuard\Rejection', 'CodebarAg\LaravelJsonBodyGuard\Reason'])
    ->not->toUse('Illuminate');
