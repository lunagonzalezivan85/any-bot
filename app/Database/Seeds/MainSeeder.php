<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MainSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // Idempotent seed: skip if plans already exist
        if ($this->db->table('plans')->countAllResults() > 0) {
            return;
        }

        $this->db->table('plans')->insertBatch([
            [
                'nombre'            => 'Starter',
                'max_busquedas_mes' => 30,
                'max_prospectos'    => 300,
                'max_agentes'       => 2,
                'max_conv_wa_dia'   => 20,
                'activo'            => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'nombre'            => 'Pro',
                'max_busquedas_mes' => 200,
                'max_prospectos'    => 5000,
                'max_agentes'       => 10,
                'max_conv_wa_dia'   => 80,
                'activo'            => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ]);

        $starterId = $this->db->table('plans')->where('nombre', 'Starter')->get()->getRow()->id;
        $proId     = $this->db->table('plans')->where('nombre', 'Pro')->get()->getRow()->id;

        $this->db->table('tenants')->insertBatch([
            [
                'nombre'     => 'Clínica Demo Alfa',
                'plan_id'    => $proId,
                'pais'       => 'AR',
                'estado'     => 'activo',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre'     => 'Agencia Demo Beta',
                'plan_id'    => $starterId,
                'pais'       => 'MX',
                'estado'     => 'activo',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $tenantAlfa = $this->db->table('tenants')->where('nombre', 'Clínica Demo Alfa')->get()->getRow()->id;
        $tenantBeta = $this->db->table('tenants')->where('nombre', 'Agencia Demo Beta')->get()->getRow()->id;

        $passHash = password_hash('Admin123!', PASSWORD_DEFAULT);

        $this->db->table('users')->insertBatch([
            [
                'tenant_id'  => null,
                'nombre'     => 'Super Admin',
                'email'      => 'superadmin@arm.local',
                'password'   => $passHash,
                'rol'        => 'superadmin',
                'activo'     => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tenant_id'  => $tenantAlfa,
                'nombre'     => 'Admin Alfa',
                'email'      => 'admin@alfa.local',
                'password'   => $passHash,
                'rol'        => 'tenant_admin',
                'activo'     => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tenant_id'  => $tenantAlfa,
                'nombre'     => 'Agente Alfa',
                'email'      => 'agente@alfa.local',
                'password'   => $passHash,
                'rol'        => 'agente',
                'activo'     => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tenant_id'  => $tenantBeta,
                'nombre'     => 'Admin Beta',
                'email'      => 'admin@beta.local',
                'password'   => $passHash,
                'rol'        => 'tenant_admin',
                'activo'     => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}

