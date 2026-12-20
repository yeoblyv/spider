<?php

declare(strict_types=1);

/** @var int $int */
/** @var float $float */
/** @var bool $flag */
/** @var \DateTimeInterface $date */
/** @var null $nothing */
?>
<?= $int ?>|<?= $float ?>|<?= var_export($flag, true) ?>|<?= $date->format('Y') ?>|<?= $nothing === null ? 'null' : 'set' ?>