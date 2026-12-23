<?php
$creatorName = setting('creator_name');
$creatorUrl  = setting('creator_url');
?>
<footer class="site-footer">
    &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>
    <?php if ($creatorName !== ''): ?>
        · Dibuat oleh
        <?php if ($creatorUrl !== ''): ?>
            <a href="<?= e($creatorUrl) ?>" target="_blank" rel="noopener"><?= e($creatorName) ?></a>
        <?php else: ?>
            <strong><?= e($creatorName) ?></strong>
        <?php endif; ?>
    <?php endif; ?>
</footer>
</div>
</body>
</html>
