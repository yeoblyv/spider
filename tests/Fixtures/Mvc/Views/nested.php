<?php

declare(strict_types=1);

/** @var array{outer: array<string, string>} $map */
?>
<?php foreach ($map['outer'] as $key => $value): ?><?= $key ?>=<?= $value ?>;<?php endforeach; ?>