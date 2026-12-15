<?php

namespace Deron\CodeIgniterKeycloak\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * users.keycloak_id: nullable and unique. After the first login, users are matched on it
 * rather than on email, so a later email change in either system doesn't break the link.
 * Run with: php spark migrate --all
 */
class AddKeycloakIdToUsers extends Migration
{
    public function up(): void
    {
        [$table, $column] = $this->target();

        $this->forge->addColumn($table, [$column => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]]);
        // Added separately: SQLite can't add a UNIQUE column with ALTER TABLE.
        $this->db->query(sprintf('CREATE UNIQUE INDEX %1$s_%2$s_unique ON %1$s (%2$s)', $this->db->prefixTable($table), $column));
    }

    public function down(): void
    {
        [$table, $column] = $this->target();

        // Rolling back every namespace may drop the app's users table first.
        if (! $this->db->tableExists($table) || ! $this->db->fieldExists($column, $table)) {
            return;
        }

        $this->forge->dropKey($table, $this->db->prefixTable($table)."_{$column}_unique", false);

        // CodeIgniter's SQLite table rebuild fails here; SQLite 3.35+ drops the column itself.
        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->query(sprintf('ALTER TABLE %s DROP COLUMN %s', $this->db->prefixTable($table), $column));
        } else {
            $this->forge->dropColumn($table, $column);
        }
    }

    /** @return array{string, string} */
    private function target(): array
    {
        $users = service('keycloak')->users();

        return [$users->table, $users->keycloakId];
    }
}
