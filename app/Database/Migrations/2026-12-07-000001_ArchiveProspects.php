<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * R-I: eliminar un prospecto lo archiva (soft delete) en vez de borrar en cascada su chat, actividades,
 * cotizaciones y tickets. Con `deleted_at` el prospecto desaparece de la app y no se puede escribir a ese número.
 */
class ArchiveProspects extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('prospects', [
            'deleted_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'updated_at'],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('prospects', 'deleted_at');
    }
}
