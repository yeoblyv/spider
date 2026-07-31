<?php

declare(strict_types=1);

/** @var callable $e */
/** @var callable $raw */
$nonce = \Spider\Security\Csp\Nonce::get();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title><?= $e($title ?? 'Spider MVC') ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Victor+Mono..." rel="stylesheet">

    <link rel="stylesheet" href="/assets/css/oblyvantsov.css">

    <style nonce="<?= $nonce ?>">
        body {
            font-family: sans-serif;
        }
    </style>
</head>

<body>
    <header class="header">
        <div class="container nav">
            <a href="/" style="margin-right: 15px;">Home</a>
            <a href="/search">Search</a>
        </div>
    </header>

    <main class="container section">
        <?= $raw($content ?? '') ?>
    </main>

    <footer class="container">
        <hr><small>© Spider MVC</small>
    </footer>

    <script src="/assets/js/oblyvantsov.js" nonce="<?= $nonce ?>"></script>
</body>

</html>