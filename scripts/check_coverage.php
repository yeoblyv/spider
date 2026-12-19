<?php

declare(strict_types=1);

$arguments = $_SERVER['argv'] ?? [];
if (count($arguments) !== 2 || ($minimum = filter_var($arguments[1], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 100],
])) === false) {
    fwrite(STDERR, "Usage: php scripts/check_coverage.php <minimum-percent> < clover.xml\n");
    exit(2);
}

$xml = stream_get_contents(STDIN);
$report = $xml === false ? false : @simplexml_load_string($xml, options: LIBXML_NONET);
if ($report === false || $report->getName() !== 'coverage' || count($report->project->metrics) !== 1) {
    fwrite(STDERR, "Expected a Clover coverage report with project metrics.\n");
    exit(2);
}

$metrics = $report->project->metrics;
$total = filter_var((string) $metrics['statements'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$covered = filter_var((string) $metrics['coveredstatements'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($total === false || $covered === false || $covered > $total) {
    fwrite(STDERR, "Coverage report contains invalid or empty statement counts.\n");
    exit(2);
}

$passes = 100 * $covered >= $minimum * $total;
printf(
    "Line coverage: %.2f%% (%d/%d). Required: %d%%. %s\n",
    100 * $covered / $total,
    $covered,
    $total,
    $minimum,
    $passes ? 'PASS' : 'FAIL',
);

exit($passes ? 0 : 1);
