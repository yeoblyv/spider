<?php

declare(strict_types=1);

$finder = (new PhpCsFixer\Finder())
    ->in([
        __DIR__ . '/Spider',
        __DIR__ . '/tests',
        __DIR__ . '/skeleton/spider-app/Private',
        __DIR__ . '/skeleton/spider-app/scripts',
        __DIR__ . '/skeleton/spider-plugin/src',
    ])
    ->append([
        __DIR__ . '/skeleton/spider-app/Public/index.php',
        __DIR__ . '/skeleton/spider-app/bootstrap.php',
        __DIR__ . '/skeleton/spider-app/bin/spider',
    ]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
        'declare_strict_types' => true,
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
        'trailing_comma_in_multiline' => true,
        'no_trailing_whitespace' => true,
        'no_whitespace_in_blank_line' => true,
        'blank_line_after_namespace' => true,
        'single_blank_line_at_eof' => true,
    ])
    ->setFinder($finder);
