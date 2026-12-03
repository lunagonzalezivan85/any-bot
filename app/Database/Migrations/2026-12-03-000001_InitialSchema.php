<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class InitialSchema extends Migration
{
    public function up(): void
    {
        // 1. plans
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nombre'            => ['type' => 'VARCHAR', 'constraint' => 80],
            'max_busquedas_mes' => ['type' => 'INT', 'unsigned' => true, 'default' => 50],
            'max_prospectos'    => ['type' => 'INT', 'unsigned' => true, 'default' => 500],
            'max_agentes'       => ['type' => 'INT', 'unsigned' => true, 'default' => 3],
            'max_conv_wa_dia'   => ['type' => 'INT', 'unsigned' => true, 'default' => 30],
            'activo'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('plans');

        // 2. tenants
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nombre'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'plan_id'    => ['type' => 'INT', 'unsigned' => true],
            'pais'       => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'AR'],
            'estado'     => ['type' => 'ENUM', 'constraint' => ['activo', 'suspendido'], 'default' => 'activo'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('plan_id');
        $this->forge->addForeignKey('plan_id', 'plans', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('tenants');

        // 3. users
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'nombre'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'rol'        => ['type' => 'ENUM', 'constraint' => ['superadmin', 'tenant_admin', 'agente'], 'default' => 'agente'],
            'activo'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('users');

        // 4. directories
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'unsigned' => true],
            'nombre'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'url_base'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'pais'       => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'AR'],
            'selectores' => ['type' => 'JSON', 'null' => true],
            'activo'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('directories');

        // 5. searches
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'rubro'      => ['type' => 'VARCHAR', 'constraint' => 120],
            'zona'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'fuentes'    => ['type' => 'JSON'],
            'estado'     => ['type' => 'ENUM', 'constraint' => ['pending', 'running', 'done', 'error'], 'default' => 'pending'],
            'error_msg'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('user_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('searches');

        // 6. findings
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'   => ['type' => 'INT', 'unsigned' => true],
            'search_id'   => ['type' => 'INT', 'unsigned' => true],
            'nombre'      => ['type' => 'VARCHAR', 'constraint' => 180],
            'telefono'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'web'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'direccion'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'rubro'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'zona'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'rating'      => ['type' => 'DECIMAL', 'constraint' => '3,2', 'null' => true],
            'num_resenas' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'resenas'     => ['type' => 'JSON', 'null' => true],
            'sociales'    => ['type' => 'JSON', 'null' => true],
            'fuente'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'fuente_url'  => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'convertido'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('search_id');
        $this->forge->addKey(['tenant_id', 'telefono']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('search_id', 'searches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('findings');

        // 7. prospects
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'   => ['type' => 'INT', 'unsigned' => true],
            'finding_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'assigned_to' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'nombre'      => ['type' => 'VARCHAR', 'constraint' => 180],
            'telefono'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'web'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'direccion'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'rubro'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'zona'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'fuente'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'etapa'       => ['type' => 'ENUM', 'constraint' => ['Nuevo', 'Contactado', 'Interesado', 'Negociacion', 'Ganado', 'Perdido'], 'default' => 'Nuevo'],
            'notas'       => ['type' => 'TEXT', 'null' => true],
            'wa_valid'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('assigned_to');
        $this->forge->addKey(['tenant_id', 'telefono']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('prospects');

        // 8. tags
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'unsigned' => true],
            'nombre'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'color'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'primary'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('tags');

        // 9. prospect_tag
        $this->forge->addField([
            'prospect_id' => ['type' => 'INT', 'unsigned' => true],
            'tag_id'      => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addKey(['prospect_id', 'tag_id'], true);
        $this->forge->addForeignKey('prospect_id', 'prospects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('tag_id', 'tags', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('prospect_tag');

        // 10. activities
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'   => ['type' => 'INT', 'unsigned' => true],
            'prospect_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'tipo'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'detalle'     => ['type' => 'TEXT', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('prospect_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('prospect_id', 'prospects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('activities');

        // 11. wa_sessions
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'    => ['type' => 'INT', 'unsigned' => true],
            'telefono'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'estado'       => ['type' => 'ENUM', 'constraint' => ['disconnected', 'qr', 'connected'], 'default' => 'disconnected'],
            'ultimo_qr_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wa_sessions');

        // 12. wa_messages
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'   => ['type' => 'INT', 'unsigned' => true],
            'prospect_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'direccion'   => ['type' => 'ENUM', 'constraint' => ['out', 'in']],
            'tipo'        => ['type' => 'ENUM', 'constraint' => ['text', 'image', 'document'], 'default' => 'text'],
            'cuerpo'      => ['type' => 'TEXT', 'null' => true],
            'media_path'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'estado'      => ['type' => 'ENUM', 'constraint' => ['pending', 'sent', 'delivered', 'read', 'failed'], 'default' => 'pending'],
            'wa_msg_id'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('prospect_id');
        $this->forge->addKey('wa_msg_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('prospect_id', 'prospects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wa_messages');

        // 13. wa_templates
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'unsigned' => true],
            'nombre'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'cuerpo'     => ['type' => 'TEXT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wa_templates');

        // 14. wa_daily_usage
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'             => ['type' => 'INT', 'unsigned' => true],
            'fecha'                 => ['type' => 'DATE'],
            'conversaciones_nuevas' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'fecha']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wa_daily_usage');

        // 15. notifications
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'  => ['type' => 'INT', 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'tipo'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'payload'    => ['type' => 'JSON', 'null' => true],
            'leida'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('user_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('notifications');
    }

    public function down(): void
    {
        $tables = [
            'notifications', 'wa_daily_usage', 'wa_templates', 'wa_messages',
            'wa_sessions', 'activities', 'prospect_tag', 'tags', 'prospects',
            'findings', 'searches', 'directories', 'users', 'tenants', 'plans',
        ];
        foreach ($tables as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}

