<?php

declare(strict_types=1);

/** @var callable $e */
/** @var callable $csrf_field */
/** @var string $email */
/** @var string|null $error */
?>
<section class="form-container">
    <h2>Sign in</h2>

    <?php if ($error !== null): ?>
        <p class="alert" role="alert"><?= $e($error) ?></p>
    <?php endif; ?>

    <form action="/login" method="POST">
        <?= $csrf_field() ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" class="form-control" value="<?= $e($email) ?>" autocomplete="username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>

        <button type="submit" class="btn btn-primary">Sign in</button>
    </form>
</section>
