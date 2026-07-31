<?php

/** @var string $query */
/** @var array $results */
$title = 'Поиск по базе';
?>

<div class="search-container">
    <h2>Поиск статей</h2>

    <form action="/search" method="GET" style="margin-bottom: 30px;">
        <input
            type="text"
            name="q"
            class="form-control"
            placeholder="Что ищем?"
            value="<?= $e($query) ?>"
            style="padding: 10px; width: 300px;">
        <button type="submit" class="btn btn-primary">Найти</button>
    </form>

    <?php if (!empty($query)): ?>
        <?php if (count($results) > 0): ?>
            <div class="results">
                <?php foreach ($results as $row): ?>
                    <article style="border-bottom: 1px solid #eee; margin-bottom: 20px; padding-bottom: 10px;">
                        <h3><?= $e($row['title']) ?></h3>
                        <p><?= $e($row['content']) ?></p>
                        <small style="color: grey;"><?= $e($row['created_at']) ?></small>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Ничего не найдено по запросу "<strong><?= $e($query) ?></strong>".</p>
        <?php endif; ?>
    <?php endif; ?>
</div>