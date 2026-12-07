<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TenantLlmKeys extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'   => ['type' => 'INT', 'unsigned' => true],
            'nombre'      => ['type' => 'VARCHAR', 'constraint' => 80],
            'provider'    => ['type' => 'ENUM', 'constraint' => ['openai', 'gemini', 'ollama'], 'default' => 'openai'],
            'api_key_enc' => ['type' => 'TEXT'],
            'key_hint'    => ['type' => 'VARCHAR', 'constraint' => 24],
            'activo'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('llm_keys');

        $this->forge->addColumn('ai_agents', [
            'llm_key_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'model'],
        ]);
        $this->db->query(
            'ALTER TABLE ai_agents ADD CONSTRAINT fk_ai_agents_llm_key FOREIGN KEY (llm_key_id) REFERENCES llm_keys(id) ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE ai_agents DROP FOREIGN KEY fk_ai_agents_llm_key');
        $this->forge->dropColumn('ai_agents', 'llm_key_id');
        $this->forge->dropTable('llm_keys', true);
    }
}
