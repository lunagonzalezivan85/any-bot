<?php

namespace App\Controllers;

use App\Controllers\Config\BaseConfigController;
use App\Libraries\TenantContext;
use App\Models\ProspectModel;
use App\Models\TicketModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Tickets de soporte (CU-L2): creados por la IA (TSK-43) o por el equipo.
 */
class Tickets extends BaseConfigController
{
    public const STATES     = ['abierto', 'en_proceso', 'resuelto'];
    public const PRIORITIES = ['baja', 'media', 'alta'];
    public const LABELS     = ['abierto' => 'Abierto', 'en_proceso' => 'En proceso', 'resuelto' => 'Resuelto', 'baja' => 'Baja', 'media' => 'Media', 'alta' => 'Alta'];
    public const COLORS     = ['abierto' => 'danger', 'en_proceso' => 'warning', 'resuelto' => 'success', 'baja' => 'secondary', 'media' => 'info', 'alta' => 'danger'];

    protected $helpers = ['ui'];

    public function index(): string
    {
        $tenantId = TenantContext::requireId();
        $filters  = [
            'estado'    => (string) $this->request->getGet('estado'),
            'prioridad' => (string) $this->request->getGet('prioridad'),
            'mios'      => $this->request->getGet('mios') === '1',
        ];

        $model = (new TicketModel())->forTenant($tenantId)
            ->select('tickets.*, p.nombre AS prospect_nombre')
            ->join('prospects p', 'p.id = tickets.prospect_id AND p.tenant_id = tickets.tenant_id');
        if (in_array($filters['estado'], self::STATES, true)) {
            $model->where('tickets.estado', $filters['estado']);
        }
        if (in_array($filters['prioridad'], self::PRIORITIES, true)) {
            $model->where('tickets.prioridad', $filters['prioridad']);
        }
        if ($filters['mios']) {
            $model->where('tickets.assigned_to', TenantContext::userId());
        }

        return view('tickets/index', [
            'title'     => 'Tickets de soporte — ARM',
            'tickets'   => $model->orderBy("FIELD(tickets.estado, 'abierto', 'en_proceso', 'resuelto')", '', false)
                ->orderBy("FIELD(tickets.prioridad, 'alta', 'media', 'baja')", '', false)
                ->orderBy('tickets.id', 'DESC')
                ->findAll(200),
            'filters'   => $filters,
            'users'     => $this->tenantUsers($tenantId),
            'prospects' => (new ProspectModel())->forTenant($tenantId)->select('id, nombre')->orderBy('id', 'DESC')->findAll(500),
            'prospectId' => (int) $this->request->getGet('prospect'),
        ]);
    }

    public function store(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        if (! $this->validate($this->rules() + ['prospect_id' => 'required|is_natural_no_zero'])) {
            return $this->respondError('tickets', $this->firstValidationError());
        }

        $prospectId = (int) $this->request->getPost('prospect_id');
        if (! (new ProspectModel())->forTenant($tenantId)->find($prospectId)) {
            return $this->respondError('tickets', 'Prospecto no encontrado.', 404);
        }

        $id = (int) (new TicketModel())->insert([
            'tenant_id'   => $tenantId,
            'prospect_id' => $prospectId,
            'asunto'      => trim((string) $this->request->getPost('asunto')),
            'descripcion' => trim((string) $this->request->getPost('descripcion')) ?: null,
            'prioridad'   => (string) $this->request->getPost('prioridad'),
            'estado'      => 'abierto',
            'assigned_to' => $this->resolveUser($tenantId, $this->request->getPost('assigned_to')),
        ]);

        return $this->respondSuccess('tickets/' . $id, 'Ticket creado.', ['id' => $id]);
    }

    public function show(int $id): string
    {
        $tenantId = TenantContext::requireId();
        $ticket   = $this->findTicket($id);

        return view('tickets/show', [
            'title'    => 'Ticket #' . $id . ' — ARM',
            'ticket'   => $ticket,
            'prospect' => (new ProspectModel())->forTenant($tenantId)->find((int) $ticket['prospect_id']),
            'users'    => $this->tenantUsers($tenantId),
        ]);
    }

    public function update(int $id): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $this->findTicket($id);
        if (! $this->validate($this->rules() + ['estado' => 'required|in_list[' . implode(',', self::STATES) . ']'])) {
            return $this->respondError('tickets/' . $id, $this->firstValidationError());
        }

        (new TicketModel())->forTenant($tenantId)->update($id, [
            'asunto'      => trim((string) $this->request->getPost('asunto')),
            'descripcion' => trim((string) $this->request->getPost('descripcion')) ?: null,
            'prioridad'   => (string) $this->request->getPost('prioridad'),
            'estado'      => (string) $this->request->getPost('estado'),
            'assigned_to' => $this->resolveUser($tenantId, $this->request->getPost('assigned_to')),
        ]);

        return $this->respondSuccess('tickets/' . $id, 'Ticket actualizado.');
    }

    /**
     * @return array<string, string>
     */
    private function rules(): array
    {
        return [
            'asunto'      => 'required|min_length[3]|max_length[200]',
            'descripcion' => 'permit_empty|max_length[5000]',
            'prioridad'   => 'required|in_list[' . implode(',', self::PRIORITIES) . ']',
            'assigned_to' => 'permit_empty|is_natural',
        ];
    }

    /**
     * Responsable solo si pertenece al tenant activo; si no, sin asignar.
     */
    private function resolveUser(int $tenantId, mixed $raw): ?int
    {
        $id = (int) $raw;

        return $id > 0 && (new UserModel())->forTenant($tenantId)->find($id) ? $id : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tenantUsers(int $tenantId): array
    {
        return (new UserModel())->forTenant($tenantId)->select('id, nombre')->where('activo', 1)->orderBy('nombre')->findAll();
    }

    /**
     * @return array<string, mixed>
     */
    private function findTicket(int $id): array
    {
        return $this->findOwnedRecord(new TicketModel(), $id)
            ?? throw PageNotFoundException::forPageNotFound('Ticket no encontrado.');
    }
}
