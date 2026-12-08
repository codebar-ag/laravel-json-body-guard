<?php

declare(strict_types=1);

arch()->preset()->php();

arch()->preset()->security();

arch('the source uses strict types and final classes')
    ->expect('CodebarAg\JsonBodyGuard')
    ->toUseStrictTypes()
    ->classes()->toBeFinal();

arch('the guard does not depend on the framework, because it runs before Laravel boots')
    ->expect(['CodebarAg\JsonBodyGuard\JsonBodyGuard', 'CodebarAg\JsonBodyGuard\Data', 'CodebarAg\JsonBodyGuard\Enums'])
    ->not->toUse('Illuminate');
