<?php

namespace App\Controllers;

use App\Libraries\AiHandoff;
use App\Libraries\TenantContext;
use App\Libraries\WaClient;
use App\Models\ActivityModel;
use App\Models\ProspectModel;
use App\Models\WaMessageModel;
use App\Models\WaSessionModel;
use App\Models\WaTemplateModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * 1-to-1 WhatsApp chat inbox and messaging controller.
 */
class Chat extends BaseController
{
    private static ?WaClient $waClientOverride = null;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        helper('ui');
    }

    /**
     * Override WaClient instance (primarily for automated tests).
     */
    public static function setWaClient(?WaClient $client): void
    {
        self::$waClientOverride = $client;
    }

    protected function waClient(): WaClient
    {
        return self::$waClientOverride ?? new WaClient();
    }

    public function index(): string
    {
        $tenantId = TenantContext::requireId();
        $q        = trim((string) $this->request->getGet('q'));

        return view('chat/index', [
            'title'          => 'WhatsApp — ARM',
            'q'              => $q,
            'conversations'  => $this->loadConversations($tenantId, $q),
            'activeProspect' => null,
            'messages'       => [],
            'templates'      => [],
            'waSession'      => $this->loadSessionState($tenantId),
            'unreadCount'    => $this->loadUnreadCount($tenantId),
            'isTenantAdmin'  => TenantContext::role() === 'tenant_admin',
        ]);
    }

    public function prospect(int $prospectId): string|ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $prospect = (new ProspectModel())->forTenant($tenantId)->find($prospectId);
        if (! $prospect) {
            throw PageNotFoundException::forPageNotFound('Prospecto no encontrado.');
        }

        $messages = (new WaMessageModel())
            ->forTenant($tenantId)
            ->where('prospect_id', $prospectId)
            ->orderBy('id', 'ASC')
            ->findAll();

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'    => true,
                'data'  => [
                    'prospect' => $prospect,
                    'messages' => $messages,
                ],
                'error' => null,
            ]);
        }

        $q         = trim((string) $this->request->getGet('q'));
        $templates = (new WaTemplateModel())
            ->forTenant($tenantId)
            ->orderBy('nombre', 'ASC')
            ->findAll();

        return view('chat/index', [
            'title'          => esc($prospect['nombre']) . ' · WhatsApp — ARM',
            'q'              => $q,
            'conversations'  => $this->loadConversations($tenantId, $q),
            'activeProspect' => $prospect,
            'messages'       => $messages,
            'templates'      => $templates,
            'waSession'      => $this->loadSessionState($tenantId),
            'unreadCount'    => $this->loadUnreadCount($tenantId),
            'isTenantAdmin'  => TenantContext::role() === 'tenant_admin',
        ]);
    }

    public function send(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $rules    = [
            'prospect_id' => 'required|is_natural_no_zero',
            'tipo'        => 'permit_empty|in_list[text,image,document]',
            'body'        => 'permit_empty|max_length[4096]',
            'cuerpo'      => 'permit_empty|max_length[4096]',
        ];

        if (! $this->validate($rules)) {
            return $this->respondSendError(0, 'Datos inválidos para enviar el mensaje.', 422);
        }

        $prospectId = (int) $this->request->getPost('prospect_id');
        $tipo       = (string) ($this->request->getPost('tipo') ?: 'text');
        $body       = trim((string) ($this->request->getPost('body') ?? $this->request->getPost('cuerpo') ?? ''));

        $prospect = (new ProspectModel())->forTenant($tenantId)->find($prospectId);
        if (! $prospect) {
            return $this->respondSendError(0, 'Prospecto no encontrado.', 404);
        }

        if ((int) ($prospect['wa_valid'] ?? 0) !== 1) {
            return $this->respondSendError(
                $prospectId,
                'Este prospecto no tiene WhatsApp válido. El chat está deshabilitado.',
                422
            );
        }

        $phone = trim((string) ($prospect['telefono'] ?? ''));
        if ($phone === '') {
            return $this->respondSendError(
                $prospectId,
                'El prospecto no tiene un número de teléfono registrado.',
                422
            );
        }

        $mediaBase64 = $this->extractMediaBase64($tipo);
        if ($mediaBase64 === false) {
            return $this->respondSendError(
                $prospectId,
                'Archivo adjunto inválido (formatos permitidos: JPG, PNG, WEBP, PDF, DOC/DOCX; máx. 5 MB).',
                422
            );
        }

        if ($tipo === 'text' && $body === '') {
            return $this->respondSendError($prospectId, 'Escribe un mensaje antes de enviar.', 422);
        }
        if ($tipo !== 'text' && $mediaBase64 === null && $body === '') {
            return $this->respondSendError($prospectId, 'Adjunta un archivo o escribe un mensaje.', 422);
        }

        $payload = [
            'tenant_id'   => $tenantId,
            'to'          => $phone,
            'tipo'        => $tipo,
            'body'        => $body,
            'prospect_id' => $prospectId,
        ];
        if ($mediaBase64 !== null) {
            $payload['media_base64'] = $mediaBase64;
        }

        $result = $this->waClient()->sendMessage($payload);

        if (! ($result['ok'] ?? false)) {
            $errorCode = (string) ($result['error'] ?? '');
            if ($errorCode === 'not_on_whatsapp') {
                (new ProspectModel())->forTenant($tenantId)->update($prospectId, ['wa_valid' => 0]);
            }

            $friendlyError = $this->mapWaError($errorCode, (bool) ($result['offline'] ?? false));
            $status        = ($result['offline'] ?? false) ? 503 : 422;

            return $this->respondSendError($prospectId, $friendlyError, $status);
        }

        $waMsgId = is_array($result['data'] ?? null) ? ($result['data']['wa_msg_id'] ?? null) : null;
        $storedBody = $body !== '' ? $body : '[' . $tipo . ']';

        $messageId = (new WaMessageModel())->insert([
            'tenant_id'   => $tenantId,
            'prospect_id' => $prospectId,
            'user_id'     => TenantContext::userId(),
            'direccion'   => 'out',
            'tipo'        => $tipo,
            'cuerpo'      => $storedBody,
            'estado'      => 'sent',
            'wa_msg_id'   => $waMsgId,
        ], true);

        (new ActivityModel())->insert([
            'tenant_id'   => $tenantId,
            'prospect_id' => $prospectId,
            'user_id'     => TenantContext::userId(),
            'tipo'        => 'wa_sent',
            'detalle'     => mb_substr($storedBody, 0, 120),
        ]);

        // R-M (TSK-44): un humano tomó la conversación → la IA deja de responder a este prospecto.
        (new AiHandoff())->pauseForHumanReply($tenantId, $prospect, TenantContext::userId());

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'    => true,
                'data'  => [
                    'id'        => $messageId,
                    'wa_msg_id' => $waMsgId,
                    'cuerpo'    => $storedBody,
                    'tipo'      => $tipo,
                    'estado'    => 'sent',
                ],
                'error' => null,
            ]);
        }

        return redirect()->to(site_url('chat/prospect/' . $prospectId))
            ->with('success', 'Mensaje enviado por WhatsApp.');
    }

    public function logoutSession(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        if (TenantContext::role() !== 'tenant_admin') {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'ok'    => false,
                    'data'  => null,
                    'error' => 'Solo el administrador del tenant puede desvincular WhatsApp.',
                ]);
            }

            return redirect()->to(site_url('chat'))
                ->with('error', 'Solo el administrador del tenant puede desvincular WhatsApp.');
        }

        $result = $this->waClient()->logoutSession($tenantId);
        if (! ($result['ok'] ?? false)) {
            $msg = ($result['offline'] ?? false)
                ? 'El servicio de WhatsApp no está disponible para desconectar la sesión.'
                : (string) ($result['error'] ?? 'No se pudo desconectar la sesión.');

            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(503)->setJSON([
                    'ok'    => false,
                    'data'  => null,
                    'error' => $msg,
                ]);
            }

            return redirect()->to(site_url('chat'))->with('error', $msg);
        }

        $sessionRow = (new WaSessionModel())->forTenant($tenantId)->first();
        if ($sessionRow) {
            (new WaSessionModel())->forTenant($tenantId)->update((int) $sessionRow['id'], [
                'estado' => 'disconnected',
            ]);
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'    => true,
                'data'  => ['estado' => 'disconnected'],
                'error' => null,
            ]);
        }

        return redirect()->to(site_url('chat'))->with('success', 'Sesión de WhatsApp desconectada.');
    }

    public function sessionStatus(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();

        return $this->response->setJSON([
            'ok'    => true,
            'data'  => $this->loadSessionState($tenantId),
            'error' => null,
        ]);
    }

    public function unread(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();

        return $this->response->setJSON([
            'ok'    => true,
            'data'  => ['conversaciones_no_leidas' => $this->loadUnreadCount($tenantId)],
            'error' => null,
        ]);
    }

    /**
     * Load tenant prospects ordered by latest WhatsApp message.
     *
     * @return list<array<string, mixed>>
     */
    private function loadConversations(int $tenantId, string $q = ''): array
    {
        $model = (new ProspectModel())->forTenant($tenantId);
        if ($q !== '') {
            $model->groupStart()
                ->like('nombre', $q)
                ->orLike('telefono', $q)
                ->groupEnd();
        }
        $prospects = $model->orderBy('id', 'DESC')->findAll();
        if ($prospects === []) {
            return [];
        }

        $db   = \Config\Database::connect();
        $sql  = 'SELECT m.prospect_id, m.id, m.direccion, m.tipo, m.cuerpo, m.estado, m.created_at '
            . 'FROM wa_messages m '
            . 'INNER JOIN ('
            . '  SELECT prospect_id, MAX(id) AS max_id FROM wa_messages WHERE tenant_id = ? GROUP BY prospect_id'
            . ') latest ON m.id = latest.max_id '
            . 'WHERE m.tenant_id = ?';
        $rows = $db->query($sql, [$tenantId, $tenantId])->getResultArray();

        $lastByProspect = [];
        foreach ($rows as $row) {
            $lastByProspect[(int) $row['prospect_id']] = $row;
        }

        foreach ($prospects as &$p) {
            $pid               = (int) $p['id'];
            $p['last_message'] = $lastByProspect[$pid] ?? null;
        }
        unset($p);

        usort($prospects, static function (array $a, array $b): int {
            $aMsgId = (int) ($a['last_message']['id'] ?? 0);
            $bMsgId = (int) ($b['last_message']['id'] ?? 0);
            if ($aMsgId !== $bMsgId) {
                return $bMsgId <=> $aMsgId;
            }

            return (int) $b['id'] <=> (int) $a['id'];
        });

        return $prospects;
    }

    /**
     * Fetch WhatsApp session state from Node service with DB fallback when offline.
     *
     * @return array{estado: string, qr: ?string, telefono: ?string, offline: bool}
     */
    private function loadSessionState(int $tenantId): array
    {
        $res = $this->waClient()->getSession($tenantId);
        if (($res['ok'] ?? false) && is_array($res['data'] ?? null)) {
            return [
                'estado'   => (string) ($res['data']['estado'] ?? 'disconnected'),
                'qr'       => $res['data']['qr'] ?? null,
                'telefono' => $res['data']['telefono'] ?? null,
                'offline'  => false,
            ];
        }

        $row = (new WaSessionModel())->forTenant($tenantId)->first();

        return [
            'estado'   => (string) ($row['estado'] ?? 'disconnected'),
            'qr'       => null,
            'telefono' => $row['telefono'] ?? null,
            'offline'  => (bool) ($res['offline'] ?? true),
        ];
    }

    private function loadUnreadCount(int $tenantId): int
    {
        $res = $this->waClient()->getUnread($tenantId);
        if (($res['ok'] ?? false) && is_array($res['data'] ?? null)) {
            return (int) ($res['data']['conversaciones_no_leidas'] ?? 0);
        }

        return 0;
    }

    private function mapWaError(string $errorCode, bool $offline): string
    {
        if ($offline) {
            return 'El servicio de WhatsApp no está disponible en este momento. Verifica que el microservicio Node esté encendido.';
        }

        return match ($errorCode) {
            'limit_reached'   => 'Límite diario de conversaciones nuevas alcanzado. Intenta mañana.',
            'not_on_whatsapp' => 'El número no está registrado en WhatsApp. Se deshabilitó el chat para este prospecto.',
            'no_session'      => 'No hay una sesión de WhatsApp vinculada. Vincula tu WhatsApp mediante código QR.',
            default           => $errorCode !== '' ? $errorCode : 'No se pudo enviar el mensaje por WhatsApp.',
        };
    }

    /**
     * @return string|null|false Base64 string, null if no file, or false on validation error.
     */
    private function extractMediaBase64(string $tipo): string|null|false
    {
        if ($tipo === 'text') {
            return null;
        }

        $file = $this->request->getFile('media');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return false;
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            return false;
        }

        $allowedMimes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        if (! in_array($file->getMimeType(), $allowedMimes, true)) {
            return false;
        }

        $contents = file_get_contents($file->getTempName());
        if ($contents === false) {
            return false;
        }

        return base64_encode($contents);
    }

    private function respondSendError(int $prospectId, string $message, int $status): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'ok'    => false,
                'data'  => null,
                'error' => $message,
            ]);
        }

        $target = $prospectId > 0 ? site_url('chat/prospect/' . $prospectId) : site_url('chat');

        return redirect()->to($target)->with('error', $message);
    }
}
