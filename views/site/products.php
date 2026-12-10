<?php

use app\assets\ProductCatalogAsset;
use yii\helpers\Html;

ProductCatalogAsset::register($this);

$this->title = 'Каталог товаров';
?>
<div class="site-catalog">
    <h1><?= Html::encode($this->title) ?></h1>

    <!-- Vue.js storefront client (mounted by webpack bundle) -->
    <div id="app" class="app">
        <app-header></app-header>
        <cart></cart>
        <categories></categories>
        <div class="catalog">
            <catalog></catalog>
        </div>
        <app-footer></app-footer>
    </div>

    <!-- Server-side product list (Yii ActiveRecord) -->
    <?php if (!empty($products)): ?>
        <table class="table table-bordered table-striped mt-4">
            <thead>
            <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Категория</th>
                <th>Цена</th>
                <th>Остаток</th>
                <th>Статус</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?= $product->id ?></td>
                    <td><?= Html::encode($product->title) ?></td>
                    <td><?= Html::encode($product->category?->title ?? '—') ?></td>
                    <td><?= Html::encode($product->price) ?> руб.</td>
                    <td><?= (int) $product->stock ?></td>
                    <td><?= $product->is_active ? 'активен' : 'не активен' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p>Всего активных товаров: <?= count($products) ?></p>
    <?php else: ?>
        <p>Товары не найдены.</p>
    <?php endif; ?>
</div>
