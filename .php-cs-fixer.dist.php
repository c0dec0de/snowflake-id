<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

return new Config()
    ->setFinder(
        Finder::create()
            ->in(__DIR__)
            ->exclude('build')
    )
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PHP84Migration' => true,
        '@PhpCsFixer' => true,
        '@PhpCsFixer:risky' => true,
        '@PHPUnit100Migration:risky' => true,
        'class_attributes_separation' => [
            'elements' => [
                'method' => 'one',
                'property' => 'one',
                'case' => 'one',
            ],
        ],
        'concat_space' => [
            'spacing' => 'one',
        ],
        'date_time_create_from_format_call' => true,
        'date_time_immutable' => true,
        'global_namespace_import' => [
            'import_classes' => true,
            'import_constants' => null,
            'import_functions' => null,
        ],
        'increment_style' => false,
        'mb_str_functions' => true,
        'method_argument_space' => [
            'on_multiline' => 'ensure_fully_multiline',
        ],
        'native_function_invocation' => [
            'include' => ['@all'],
            'exclude' => ['getmypid', 'hrtime'],
        ],
        'no_superfluous_phpdoc_tags' => [
            'remove_inheritdoc' => true,
        ],
        'ordered_attributes' => true,
        'ordered_interfaces' => true,
        'php_unit_internal_class' => false,
        'phpdoc_align' => [
            'align' => 'left',
        ],
        'phpdoc_line_span' => [
            'const' => 'single',
            'property' => 'single',
            'method' => 'single',
        ],
        'phpdoc_no_empty_return' => true,
        'phpdoc_no_package' => true,
        'no_empty_phpdoc' => true,
        'phpdoc_param_order' => true,
        'php_unit_data_provider_name' => true,
        'php_unit_test_class_requires_covers' => false,
        'regular_callable_call' => true,
        'return_assignment' => false,
        'simplified_if_return' => true,
        'simplified_null_return' => true,
        'single_line_throw' => false,
        'static_lambda' => true,
        'declare_strict_types' => true,
        'trailing_comma_in_multiline' => [
            'elements' => [
                'arguments',
                'arrays',
                'match',
                'parameters',
            ],
        ],
        'yoda_style' => [
            'equal' => false,
            'identical' => false,
            'less_and_greater' => false,
        ],
    ])
;
