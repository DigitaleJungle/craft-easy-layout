<?php
namespace digitalejungle\crafteasylayout\migrations;

use Craft;
use craft\db\Migration;

/**
 * m250511_173630_create_easy_layout_tables migration.
 */
class m250511_173630_create_easy_layout_tables extends Migration
{
    /**
     * @inheritdoc
     */
    public function safeUp(): bool
    {
        // Create the main blocks table
        $this->createTable('{{%easy_layout_blocks}}', [
            'id'             => $this->primaryKey(),
            'fieldId'        => $this->integer()->notNull(),
            'ownerId'        => $this->integer()->notNull(),
            'typeId'         => $this->integer()->notNull(),
            'blockId'        => $this->integer()->notNull(),
            'sortOrder'      => $this->integer()->notNull()->defaultValue(0),
            'width'          => $this->smallInteger()->notNull(),
            'startPosition'  => $this->smallInteger()->notNull(),
            'dateCreated'    => $this->dateTime()->notNull(),
            'dateUpdated'    => $this->dateTime()->notNull(),
            'uid'            => $this->uid(),
        ]);

        // Foreign keys
        $this->addForeignKey(
            null,
            '{{%easy_layout_blocks}}',
            'fieldId',
            '{{%fields}}',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            null,
            '{{%easy_layout_blocks}}',
            'ownerId',
            '{{%elements}}',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            null,
            '{{%easy_layout_blocks}}',
            'blockId',
            '{{%elements}}',
            'id',
            'CASCADE'
        );

        // Index on typeId for faster filtering by entry-type
        $this->createIndex(
            null,
            '{{%easy_layout_blocks}}',
            'typeId'
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    public function safeDown(): bool
    {
        $this->dropTable('{{%easy_layout_blocks}}');
        return true;
    }
}
