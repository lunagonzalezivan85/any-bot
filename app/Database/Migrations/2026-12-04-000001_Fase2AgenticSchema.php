<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Fase2AgenticSchema extends Migration
{
    private const TABLES = ['tickets', 'quotes', 'knowledge_chunks', 'knowledge_docs', 'products', 'ai_agents'];

    public function up(): void
    {
        $id        = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $tenantId  = ['type' => 'INT', 'unsigned' => true];
        $timestamp = ['type' => 'DATETIME', 'null' => true];

        // 1. ai_agents
        $this->forge->addField([
            'id'                => $id,
            'tenant_id'         => $tenantId,
            'nombre'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'rol'               => ['type' => 'ENUM', 'constraint' => ['ventas', 'soporte', 'mixto'], 'default' => 'mixto'],
            'objetivo'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'tono'              => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'provider'          => ['type' => 'ENUM', 'constraint' => ['ollama', 'openai', 'gemini'], 'default' => 'ollama'],
            'model'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'system_prompt'     => ['type' => 'TEXT'],
            'max_descuento_pct' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'horario_json'      => ['type' => 'JSON', 'null' => true],
            'activo'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'        => $timestamp,
            'updated_at'        => $timestamp,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('ai_agents');

        // 2. products (borradores de CU-J3 = activo 0)
        $this->forge->addField([
            'id'          => $id,
            'tenant_id'   => $tenantId,
            'sku'         => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'nombre'      => ['type' => 'VARCHAR', 'constraint' => 180],
            'descripcion' => ['type' => 'TEXT', 'null' => true],
            'precio'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'moneda'      => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
            'stock'       => ['type' => 'INT', 'null' => true],
            'payment_url' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'activo'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => $timestamp,
            'updated_at'  => $timestamp,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addUniqueKey(['tenant_id', 'sku']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('products');

        // 3. knowledge_docs
        $this->forge->addField([
            'id'           => $id,
            'tenant_id'    => $tenantId,
            'titulo'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'tipo'         => ['type' => 'ENUM', 'constraint' => ['faq', 'doc', 'pdf', 'url'], 'default' => 'doc'],
            'contenido'    => ['type' => 'MEDIUMTEXT', 'null' => true],
            'archivo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'fuente_url'   => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'estado'       => ['type' => 'ENUM', 'constraint' => ['borrador', 'activo'], 'default' => 'borrador'],
            'activo'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => $timestamp,
            'updated_at'   => $timestamp,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('knowledge_docs');

        // 4. knowledge_chunks
        $this->forge->addField([
            'id'             => $id,
            'tenant_id'      => $tenantId,
            'doc_id'         => ['type' => 'INT', 'unsigned' => true],
            'chunk_index'    => ['type' => 'INT', 'unsigned' => true],
            'texto'          => ['type' => 'TEXT'],
            'embedding_json' => ['type' => 'JSON', 'null' => true],
            'created_at'     => $timestamp,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'doc_id']);
        $this->forge->addUniqueKey(['doc_id', 'chunk_index']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('doc_id', 'knowledge_docs', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('knowledge_chunks');

        // 5. quotes
        $this->forge->addField([
            'id'            => $id,
            'tenant_id'     => $tenantId,
            'prospect_id'   => ['type' => 'INT', 'unsigned' => true],
            'created_by_ai' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'items_json'    => ['type' => 'JSON'],
            'descuento_pct' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'total'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'estado'        => ['type' => 'ENUM', 'constraint' => ['borrador', 'enviada', 'aceptada', 'pagada'], 'default' => 'borrador'],
            'payment_url'   => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at'    => $timestamp,
            'updated_at'    => $timestamp,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('prospect_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('prospect_id', 'prospects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('quotes');

        // 6. tickets
        $this->forge->addField([
            'id'          => $id,
            'tenant_id'   => $tenantId,
            'prospect_id' => ['type' => 'INT', 'unsigned' => true],
            'assigned_to' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'asunto'      => ['type' => 'VARCHAR', 'constraint' => 200],
            'descripcion' => ['type' => 'TEXT', 'null' => true],
            'prioridad'   => ['type' => 'ENUM', 'constraint' => ['baja', 'media', 'alta'], 'default' => 'media'],
            'estado'      => ['type' => 'ENUM', 'constraint' => ['abierto', 'en_proceso', 'resuelto'], 'default' => 'abierto'],
            'created_at'  => $timestamp,
            'updated_at'  => $timestamp,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('prospect_id');
        $this->forge->addKey('assigned_to');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('prospect_id', 'prospects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('assigned_to', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('tickets');

        // 7. alteraciones
        $this->forge->addColumn('prospects', [
            'ai_paused' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'wa_valid'],
        ]);
        $this->forge->addColumn('plans', [
            'max_ai_agents'         => ['type' => 'INT', 'unsigned' => true, 'default' => 1, 'after' => 'max_conv_wa_dia'],
            'max_ai_respuestas_mes' => ['type' => 'INT', 'unsigned' => true, 'default' => 500, 'after' => 'max_ai_agents'],
        ]);
        // R-N: respuestas IA del mes = wa_messages out con ai_agent_id NOT NULL
        $this->forge->addColumn('wa_messages', [
            'ai_agent_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'user_id'],
        ]);
        $this->forge->addKey(['tenant_id', 'ai_agent_id', 'created_at'], false, false, 'idx_wa_messages_ai');
        $this->forge->processIndexes('wa_messages');
    }

    public function down(): void
    {
        $this->forge->dropKey('wa_messages', 'idx_wa_messages_ai', false);
        $this->forge->dropColumn('wa_messages', 'ai_agent_id');
        $this->forge->dropColumn('plans', ['max_ai_agents', 'max_ai_respuestas_mes']);
        $this->forge->dropColumn('prospects', 'ai_paused');

        foreach (self::TABLES as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
