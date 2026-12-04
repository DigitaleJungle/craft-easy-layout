<?php

namespace digitalejungle\crafteasylayout\migrations;

use craft\db\Migration;

/**
 * Stores each nested entry's grid width, keyed by entry ID.
 * No field needs to be added to any entry type for this.
 */
class Install extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->tableExists('{{%easylayout_widths}}')) {
            $this->createTable('{{%easylayout_widths}}', [
                'entryId' => $this->integer()->notNull(),
                'width' => $this->integer()->notNull(),
                'x' => $this->integer()->null(),
                'y' => $this->integer()->null(),
                'dateCreated' => $this->dateTime()->notNull(),
                'dateUpdated' => $this->dateTime()->notNull(),
                'uid' => $this->uid(),
                'PRIMARY KEY(entryId)',
            ]);

            $this->addForeignKey(
                null,
                '{{%easylayout_widths}}',
                ['entryId'],
                '{{%elements}}',
                ['id'],
                'CASCADE',
                'CASCADE'
            );
        }

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists('{{%easylayout_widths}}');

        return true;
    }
}
