<?php

namespace digitalejungle\crafteasylayout\migrations;

use craft\db\Migration;

/**
 * Adds the row index (y), so a block's vertical position — not just its
 * horizontal x — can actually be saved.
 */
class m261202_000000_add_y_to_easylayout_widths extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->columnExists('{{%easylayout_widths}}', 'y')) {
            $this->addColumn('{{%easylayout_widths}}', 'y', $this->integer()->null()->after('x'));
        }

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropColumn('{{%easylayout_widths}}', 'y');

        return true;
    }
}
