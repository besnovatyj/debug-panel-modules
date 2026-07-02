<?php

/*
 * Copyright (c) 2026 Besnovatyj. Licensed under the MIT License.
 */

/**
 * @var \yii\web\View $this
 * @var string $url
 * @var int $count
 * @var int $loaded
 */
?>
<div class="yii-debug-toolbar__block">
    <a href="<?= $url ?>">
        Modules
        <span class="yii-debug-toolbar__label yii-debug-toolbar__label_<?= $count ? 'info' : 'default' ?>">
            <?= $loaded ?> / <?= $count ?>
        </span>
    </a>
</div>
