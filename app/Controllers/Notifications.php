<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\NotificationModel;
use CodeIgniter\HTTP\ResponseInterface;

class Notifications extends BaseController
{
    public function unread(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $userId   = TenantContext::userId();

        $model = (new NotificationModel())
            ->forTenant($tenantId)
            ->where('leida', 0);

        if ($userId !== null) {
            $model->groupStart()
                ->where('user_id', $userId)
                ->orWhere('user_id', null)
                ->groupEnd();
        }

        $count = $model->countAllResults(false);
        $rows  = $model->orderBy('id', 'DESC')->limit(10)->findAll();

        $items = array_map(static function (array $row): array {
            $payload = $row['payload'] ?? null;
            if (is_string($payload) && $payload !== '') {
                $decoded = json_decode($payload, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $payload = $decoded;
                }
            }

            return [
                'id'         => (int) $row['id'],
                'tipo'       => (string) ($row['tipo'] ?? ''),
                'payload'    => $payload,
                'created_at' => $row['created_at'] ?? null,
            ];
        }, $rows);

        return $this->response->setJSON([
            'ok'    => true,
            'data'  => [
                'count' => $count,
                'items' => $items,
            ],
            'error' => null,
        ]);
    }

    public function readAll(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $userId   = TenantContext::userId();

        $model   = new NotificationModel();
        $builder = $model->builder();
        $builder->where('tenant_id', $tenantId)
            ->where('leida', 0);

        if ($userId !== null) {
            $builder->groupStart()
                ->where('user_id', $userId)
                ->orWhere('user_id', null)
                ->groupEnd();
        }

        $builder->set('leida', 1)->update();
        $updated = $model->db->affectedRows();

        return $this->response->setJSON([
            'ok'    => true,
            'data'  => ['updated' => $updated],
            'error' => null,
        ]);
    }
}
