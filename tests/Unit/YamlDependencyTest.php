<?php

declare(strict_types=1);

use Composer\Semver\Semver;

it('only admits patched YAML lines without dropping the supported PHP or Laravel lines', function (string $version, bool $allowed): void {
    $manifest = json_decode(file_get_contents(__DIR__.'/../../composer.json'), true, flags: JSON_THROW_ON_ERROR);

    expect(Semver::satisfies($version, $manifest['require']['symfony/yaml']))->toBe($allowed)
        ->and(Semver::satisfies('8.2.0', $manifest['require']['php']))->toBeTrue();

    foreach (['11.0.0', '12.0.0', '13.0.0'] as $laravel) {
        expect(Semver::satisfies($laravel, $manifest['require']['illuminate/contracts']))->toBeTrue();
    }
})->with([
    'older 6.0' => ['6.0.0', false],
    'older 6.3' => ['6.3.99', false],
    'earlier 6.4 fix' => ['6.4.44', false],
    'last affected 6.4' => ['6.4.49', false],
    'fixed 6.4' => ['6.4.50', true],
    'older 7.0' => ['7.0.0', false],
    'older 7.3' => ['7.3.99', false],
    'earlier 7.4 fix' => ['7.4.17', false],
    'last affected 7.4' => ['7.4.22', false],
    'fixed 7.4' => ['7.4.23', true],
    'older 8.0' => ['8.0.0', false],
    'earlier 8.1 fix' => ['8.1.5', false],
    'last affected 8.1' => ['8.1.10', false],
    'fixed 8.1' => ['8.1.11', true],
    'future major' => ['9.0.0', false],
]);
