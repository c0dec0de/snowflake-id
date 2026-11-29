<?php

declare(strict_types=1);

use Rector\CodingStyle\Rector\ClassConst\RemoveFinalFromConstRector;
use Rector\Config\RectorConfig;
use Rector\PHPUnit\CodeQuality\Rector\Class_\AddSeeTestAnnotationRector;
use Rector\Set\ValueObject\SetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
    ])
    ->withCache(__DIR__ . '/build/cache/rector')
    ->withTypeCoverageLevel(50)
    ->withDeadCodeLevel(51)
    ->withCodeQualityLevel(71)
    ->withParallel()
    ->withRootFiles()
    ->withComposerBased(
        doctrine: true,
    )
    ->withPhpSets(php84: true)
    ->withSets([
        SetList::CODING_STYLE,
        SetList::PRIVATIZATION,
        SetList::RECTOR_PRESET,
    ])
    ->withImportNames(
        importDocBlockNames: true,
        importShortClasses: true,
        removeUnusedImports: true,
    )
    ->withSkip([
        AddSeeTestAnnotationRector::class,
        RemoveFinalFromConstRector::class,
    ])
;
