<?php

declare(strict_types=1);

arch('domain does not depend on frameworks, libraries or outer layers', function (): void {
    expect('App\Domain')->not->toUse(['Illuminate', 'OpenSpout', 'App\Application', 'App\Infrastructure', 'App\Http']);
});

arch('application depends only on the domain', function (): void {
    expect('App\Application')->not->toUse(['Illuminate', 'OpenSpout', 'App\Infrastructure', 'App\Http']);
});

arch('infrastructure does not depend on the http layer', function (): void {
    expect('App\Infrastructure')->not->toUse(['App\Http']);
});

arch('domain classes are final', function (): void {
    expect('App\Domain')->classes()->toBeFinal();
});

arch('application code uses strict types', function (): void {
    expect('App')->toUseStrictTypes();
});

arch('no debugging or output functions', function (): void {
    expect(['dd', 'dump', 'var_dump', 'print_r', 'die', 'exit', 'ray'])->not->toBeUsed();
});
