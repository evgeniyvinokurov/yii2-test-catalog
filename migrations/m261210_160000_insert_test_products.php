<?php

use yii\db\Migration;

/**
 * Handles inserting test categories and products.
 */
class m261210_160000_insert_test_products extends Migration
{
    public function safeUp()
    {
        // Категории
        $this->batchInsert('{{%category}}', ['title', 'slug', 'parent_id'], [
            ['Электроника', 'elektronika', null],
            ['Смартфоны', 'smartfony', 1],
            ['Ноутбуки', 'noutbuki', 1],
            ['Одежда', 'odezhda', null],
            ['Обувь', 'obuv', 4],
        ]);

        // Товары
        $this->batchInsert('{{%product}}', [
            'category_id',
            'title',
            'slug',
            'price',
            'stock',
            'is_active',
            'description',
            'created_at',
            'updated_at',
        ], [
            [2, 'iPhone 15', 'iphone-15', 99999.00, 10, 1, 'Смартфон Apple iPhone 15', time(), time()],
            [2, 'Samsung Galaxy S24', 'samsung-galaxy-s24', 84999.00, 5, 1, 'Смартфон Samsung Galaxy S24', time(), time()],
            [3, 'MacBook Air M2', 'macbook-air-m2', 114999.00, 3, 1, 'Ноутбук Apple MacBook Air M2', time(), time()],
            [3, 'Dell XPS 13', 'dell-xps-13', 95999.00, 0, 1, 'Ноутбук Dell XPS 13', time(), time()],
            [4, 'Футболка хлопковая', 'futbolka-khlopkovaya', 1499.00, 50, 1, 'Хлопковая футболка', time(), time()],
            [5, 'Кроссовки Nike', 'krossovki-nike', 8999.00, 20, 1, 'Кроссовки Nike для бега', time(), time()],
            [2, 'iPhone SE', 'iphone-se', 44999.00, 0, 0, 'Бюджетный смартфон Apple (неактивен)', time(), time()],
        ]);
    }

    public function safeDown()
    {
        // Сначала удаляем товары (FK ограничение), затем категории
        $this->delete('{{%product}}', ['slug' => [
            'iphone-15',
            'samsung-galaxy-s24',
            'macbook-air-m2',
            'dell-xps-13',
            'futbolka-khlopkovaya',
            'krossovki-nike',
            'iphone-se',
        ]]);

        $this->delete('{{%category}}', ['slug' => [
            'obuv',
            'smartfony',
            'noutbuki',
            'odezhda',
            'elektronika',
        ]]);
    }
}
