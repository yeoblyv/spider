<?php

declare(strict_types=1);

$names = array_keys(get_defined_vars());
// A template must not run with an object context.
$hasThis = isset($this);
?>
<?= $hasThis ? 'this' : 'no-this' ?>|<?= in_array('data', $names, true) ? 'data' : 'no-data' ?>