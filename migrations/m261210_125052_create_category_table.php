<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%category}}`.
 */
class m261210_125052_create_category_table extends Migration
{
   public function safeUp()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
        }

        $this->createTable('{{%category}}', [
            'id' => $this->primaryKey()->unsigned(),
            'parent_id' => $this->integer()->unsigned()->defaultValue(null),
            'title' => $this->string(255)->notNull(),
            'slug' => $this->string(255)->notNull()->unique(),
        ], $tableOptions);

        $this->createIndex(
            'idx-category-parent_id',
            '{{%category}}',
            'parent_id'
        );

        $this->addForeignKey(
            'fk_category_parent',
            '{{%category}}',
            'parent_id',
            '{{%category}}',
            'id',
            'SET NULL',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_category_parent', '{{%category}}');
        $this->dropIndex('idx-category-parent_id', '{{%category}}');
        $this->dropTable('{{%category}}');
    }
}
