<?php

/**
 * @noinspection DevelopmentDependenciesUsageInspection
 */

declare(strict_types=1);

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\CodeQuality\Rector\Attribute\ExplicitAttributeNamedArgsRector;
use Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector;
use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\SetList;

// Rector bundles rector-phpunit inside its own vendor directory, which editors do not index, so the PHPUnit
// sets are named by path instead of through PHPUnitSetList.
$phpunitSets = __DIR__ . '/vendor/rector/rector/vendor/rector/rector-phpunit/config/sets/';

// Every set that applies to this library. Rector 2.9 folded the old naming, instanceof, if and early-return
// sets into the sets below.
return RectorConfig::configure()
    ->withBootstrapFiles([__DIR__ . '/vendor/autoload.php'])
    ->withPaths([__DIR__ . '/src', __DIR__ . '/tests'])
    ->withRootFiles()
    ->withPhpSets(php84: true)
    ->withSets([
        SetList::CODE_QUALITY,
        SetList::CODING_STYLE,
        SetList::DEAD_CODE,
        SetList::NAMED_ARGS,
        SetList::PRIVATIZATION,
        SetList::RECTOR_PRESET,
        SetList::TYPE_DECLARATION,
        SetList::TYPE_DECLARATION_DOCBLOCKS,
        "{$phpunitSets}phpunit-code-quality.php",
        "{$phpunitSets}phpunit-narrow-asserts.php",
    ])
    ->withAttributesSets(phpunit: true)
    ->withComposerBased(phpunit: true)
    ->withTreatClassesAsFinal()
    ->withImportNames(removeUnusedImports: true)
    ->withSkip([
        // The project style checks a nullable value with `=== null`; instanceof is never a disguised null check.
        ExplicitNullableObjectInstanceRector::class,
        // PHPUnit declares its attribute constructors @no-named-arguments, which Phan enforces.
        ExplicitAttributeNamedArgsRector::class,
    ])
    ->withParallel()
    ->withCache(cacheDirectory: __DIR__ . '/.rector-cache', cacheClass: FileCacheStorage::class);
