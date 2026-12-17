<?php

declare(strict_types=1);

/**
 * This file is part of the MultiFlexi package
 *
 * https://multiflexi.eu/
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Phinx\Migration\AbstractMigration;

/**
 * A Task without a time limit: event-triggered work is not periodic, no
 * successor takes it over, so it has neither a window end nor a deadline.
 */
final class TaskNoTimeLimit extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('task')) {
            return;
        }

        $this->table('task')
            ->changeColumn('window_end', 'datetime', ['null' => true, 'comment' => 'End of the scheduling window (= next interval start), NULL = no time limit'])
            ->changeColumn('deadline', 'datetime', ['null' => true, 'comment' => 'Deadline by which the result must be ready, NULL = no time limit'])
            ->update();

        if ($this->table('task')->hasColumn('origin')) {
            $this->execute("UPDATE task SET window_end = NULL, deadline = NULL WHERE origin = 'event' AND state IN ('open', 'running')");
        }
    }

    public function down(): void
    {
        // The NOT NULL constraint cannot be restored once open-ended tasks exist
    }
}
