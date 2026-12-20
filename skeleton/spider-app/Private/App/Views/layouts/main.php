<?php

declare(strict_types=1);

/** @var callable(string): string $raw Prints a view variable unescaped. */
/** @var string|null $title Already HTML-escaped, like all view data. */
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?? 'Spider' ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>

<body>
    <header class="header">
        <nav class="container nav">
            <a href="/">Home</a>
            <a href="/search">Search</a>
            <a href="/login">Sign in</a>
        </nav>
    </header>

    <main class="container section">
        <?= $raw('content') ?>
    </main>

    <footer class="container footer">
        <small>Built with Spider</small>
    </footer>
</body>

</html>
