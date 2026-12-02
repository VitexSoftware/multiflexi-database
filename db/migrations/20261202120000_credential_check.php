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
 * Shared cache of credential availability results.
 *
 * Every job start and every page render used to run the credential
 * prototype's live check again: the in-process cache of the executor lives
 * only for one job. One row per credential keeps the last result for its
 * ttl, shared by the executor (multiflexi user) and the web (www-data).
 * source = probe (active check) | job (a job using the credential succeeded,
 * which proves availability without any extra traffic). See Redmine
 * spoje#20887: per-job probes got our IP range blocked by Microsoft.
 */
final class CredentialCheck extends AbstractMigration
{
    public function change(): void
    {
        if ($this->hasTable('credential_check') || !$this->hasTable('credentials')) {
            return;
        }

        $unsigned = ($this->getAdapter()->getOption('adapter') === 'mysql') ? ['signed' => false] : [];

        $this->table('credential_check', ['comment' => 'Last availability check result per credential (shared cache)'])
            ->addColumn('credentials_id', 'integer', array_merge(['null' => false], $unsigned))
            ->addColumn('state', 'string', ['length' => 16, 'null' => false, 'comment' => 'available | degraded | unavailable | misconfigured | unknown'])
            ->addColumn('message', 'text', ['null' => true, 'default' => null])
            ->addColumn('details', 'text', ['null' => true, 'default' => null, 'comment' => 'JSON object'])
            ->addColumn('checked_at', 'integer', ['null' => false, 'comment' => 'unix time of the check'])
            ->addColumn('ttl', 'integer', ['null' => false, 'default' => 300, 'comment' => 'seconds the result stays valid'])
            ->addColumn('source', 'string', ['length' => 8, 'null' => false, 'default' => 'probe', 'comment' => 'probe | job'])
            ->addIndex(['credentials_id'], ['unique' => true])
            ->addForeignKey('credentials_id', 'credentials', ['id'], ['constraint' => 'cc_credential_must_exist', 'delete' => 'CASCADE'])
            ->create();
    }
}
