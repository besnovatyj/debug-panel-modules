<?php


/*
 * Copyright (c) 2026 Besnovatyj. Licensed under the MIT License.
 */

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\VarDumper;
use yii\web\View;

/**
 * @var View $this
 * @var array<string, array{id: string, class: string, loaded: bool, config: mixed}> $modules
 */

$loadedCount = 0;
foreach ($modules as $info) {
    if (!empty($info['loaded'])) {
        $loadedCount++;
    }
}
$totalCount = count($modules);

$panelId = 'modules-panel-' . substr(md5((string)mt_rand()), 0, 8);

?>
<style>
    #<?= $panelId ?> .mods-list { max-height: 70vh; overflow-y: auto; }
    #<?= $panelId ?> .mods-list .list-group-item { cursor: pointer; padding: .4rem .6rem; }
    #<?= $panelId ?> .mods-list .list-group-item.active { background-color: #0d6efd; border-color: #0d6efd; color: #fff; }
    #<?= $panelId ?> .mods-list .list-group-item .badge { font-weight: normal; }
    #<?= $panelId ?> .mods-detail pre { max-height: 70vh; overflow: auto; margin: 0; }
    #<?= $panelId ?> .mods-empty { color: #666; padding: 1rem; }
    #<?= $panelId ?> .mods-meta { font-size: .85em; color: #6c757d; word-break: break-all; }
    #<?= $panelId ?> .mods-hidden { display: none; }
</style>

<div id="<?= $panelId ?>">
    <h1>
        Modules
        <small class="text-muted" style="font-size: 0.6em;">
            загружено <?= $loadedCount ?> из <?= $totalCount ?>
        </small>
    </h1>

    <?php if (empty($modules)): ?>
        <p class="mods-empty">No modules registered.</p>
    <?php else: ?>
        <div class="row">
            <div class="col-md-4">
                <div class="mb-2">
                    <input type="text" class="form-control form-control-sm mods-search"
                           placeholder="Фильтр по id или классу…">
                </div>
                <div class="mb-2 btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-secondary active" data-filter="all">Все</button>
                    <button type="button" class="btn btn-outline-success" data-filter="loaded">Загруженные</button>
                    <button type="button" class="btn btn-outline-warning" data-filter="config">Только конфиг</button>
                </div>
                <div class="list-group mods-list">
                    <?php $first = true;
                    foreach ($modules as $id => $info): ?>
                        <a href="#"
                           class="list-group-item list-group-item-action mods-item<?= $first ? ' active' : '' ?>"
                           data-target="mod-<?= md5($id) ?>"
                           data-loaded="<?= $info['loaded'] ? '1' : '0' ?>"
                           data-search="<?= Html::encode(mb_strtolower($info['id'] . ' ' . $info['class'])) ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="me-2">
                                    <strong><?= Html::encode($info['id']) ?></strong>
                                    <div class="mods-meta"><?= Html::encode($info['class']) ?></div>
                                </div>
                                <?php if ($info['loaded']): ?>
                                    <span class="badge bg-success" title="Модуль инициализирован">loaded</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark" title="Только конфиг, не инициализирован">config</span>
                                <?php endif; ?>
                            </div>
                        </a>
                        <?php $first = false; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-md-8 mods-detail">
                <?php $first = true;
                foreach ($modules as $id => $info): ?>
                    <div class="mods-pane<?= $first ? '' : ' mods-hidden' ?>" id="mod-<?= md5($id) ?>">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= Html::encode($info['id']) ?></strong>
                                    <span class="mods-meta ms-2"><?= Html::encode($info['class']) ?></span>
                                </div>
                                <?php if ($info['loaded']): ?>
                                    <span class="badge bg-success">loaded</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">config</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body p-2">
                                <pre><?= Html::encode(VarDumper::dumpAsString($info['config'], 10, false)) ?></pre>
                            </div>
                        </div>
                    </div>
                    <?php $first = false; ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    (function () {
        const root = document.getElementById(<?= Json::encode($panelId) ?>);
        if (!root) return;

        const items = root.querySelectorAll('.mods-item');
        const panes = root.querySelectorAll('.mods-pane');
        const search = root.querySelector('.mods-search');
        const filterButtons = root.querySelectorAll('[data-filter]');
        let currentFilter = 'all';

        function activate(targetId) {
            items.forEach(i => i.classList.toggle('active', i.dataset.target === targetId));
            panes.forEach(p => p.classList.toggle('mods-hidden', p.id !== targetId));
        }

        items.forEach(item => {
            item.addEventListener('click', e => {
                e.preventDefault();
                activate(item.dataset.target);
            });
        });

        function applyFilters() {
            const q = (search.value || '').trim().toLowerCase();
            let firstVisible = null;
            items.forEach(item => {
                const matchSearch = !q || item.dataset.search.indexOf(q) !== -1;
                const isLoaded = item.dataset.loaded === '1';
                const matchFilter = currentFilter === 'all'
                    || (currentFilter === 'loaded' && isLoaded)
                    || (currentFilter === 'config' && !isLoaded);
                const visible = matchSearch && matchFilter;
                item.classList.toggle('mods-hidden', !visible);
                if (visible && !firstVisible) firstVisible = item;
            });
            const activeVisible = root.querySelector('.mods-item.active:not(.mods-hidden)');
            if (!activeVisible && firstVisible) {
                activate(firstVisible.dataset.target);
            }
        }

        search.addEventListener('input', applyFilters);

        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                currentFilter = btn.dataset.filter;
                filterButtons.forEach(b => b.classList.toggle('active', b === btn));
                applyFilters();
            });
        });
    })();
</script>
