<?php

namespace App\Controllers;

use App\Libraries\CsvHandler;
use App\Libraries\TenantContext;
use App\Models\ActivityModel;
use App\Models\FindingModel;
use App\Models\ProspectModel;
use App\Models\SearchModel;
use App\Models\UserModel;
use App\Models\WaMessageModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Dashboard extends BaseController
{
    public const STAGES = CsvHandler::STAGES;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        helper('ui');
    }

    public function index(): string
    {
        $tenantId = TenantContext::requireId();

        $metrics         = $this->loadMetrics($tenantId);
        $funnel          = $this->loadFunnel($tenantId);
        $topSources      = $this->loadTopSources($tenantId);
        $agentSummary    = $this->loadAgentActivitySummary($tenantId);
        $recentActivities = $this->loadRecentActivities($tenantId);

        return view('dashboard/index', [
            'title'            => 'Dashboard — ARM',
            'pageTitle'        => 'Dashboard',
            'metrics'          => $metrics,
            'funnel'           => $funnel,
            'topSources'       => $topSources,
            'agentSummary'     => $agentSummary,
            'recentActivities' => $recentActivities,
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function loadMetrics(int $tenantId): array
    {
        $monthStart = gmdate('Y-m-01 00:00:00');

        return [
            'totalProspects'  => (new ProspectModel())->forTenant($tenantId)->countAllResults(),
            'pendingFindings' => (new FindingModel())->forTenant($tenantId)->where('convertido', 0)->countAllResults(),
            'totalFindings'   => (new FindingModel())->forTenant($tenantId)->countAllResults(),
            'waSent'          => (new WaMessageModel())->forTenant($tenantId)->where('direccion', 'out')->countAllResults(),
            'waReceived'      => (new WaMessageModel())->forTenant($tenantId)->where('direccion', 'in')->countAllResults(),
            'searchesMonth'   => (new SearchModel())->forTenant($tenantId)->where('created_at >=', $monthStart)->countAllResults(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function loadFunnel(int $tenantId): array
    {
        $counts = array_fill_keys(self::STAGES, 0);
        $rows   = (new ProspectModel())
            ->select('etapa, COUNT(*) AS total')
            ->forTenant($tenantId)
            ->groupBy('etapa')
            ->findAll();

        foreach ($rows as $row) {
            $stage = (string) ($row['etapa'] ?? '');
            if (isset($counts[$stage])) {
                $counts[$stage] = (int) $row['total'];
            }
        }

        return $counts;
    }

    /**
     * @return list<array{fuente: string, total: int, ganados: int, tasa: float}>
     */
    private function loadTopSources(int $tenantId): array
    {
        $rows = (new ProspectModel())
            ->select('fuente, etapa, COUNT(*) AS total')
            ->forTenant($tenantId)
            ->groupBy(['fuente', 'etapa'])
            ->findAll();

        $grouped = [];
        foreach ($rows as $row) {
            $source = trim((string) ($row['fuente'] ?? ''));
            if ($source === '') {
                $source = 'Manual';
            }
            if (! isset($grouped[$source])) {
                $grouped[$source] = ['fuente' => $source, 'total' => 0, 'ganados' => 0, 'tasa' => 0.0];
            }
            $cnt = (int) $row['total'];
            $grouped[$source]['total'] += $cnt;
            if (($row['etapa'] ?? '') === 'Ganado') {
                $grouped[$source]['ganados'] += $cnt;
            }
        }

        foreach ($grouped as &$item) {
            $item['tasa'] = $item['total'] > 0
                ? round(($item['ganados'] / $item['total']) * 100, 1)
                : 0.0;
        }
        unset($item);

        $list = array_values($grouped);
        usort($list, static function (array $a, array $b): int {
            if ($b['ganados'] !== $a['ganados']) {
                return $b['ganados'] <=> $a['ganados'];
            }
            if ($b['tasa'] !== $a['tasa']) {
                return $b['tasa'] <=> $a['tasa'];
            }

            return $b['total'] <=> $a['total'];
        });

        return array_slice($list, 0, 6);
    }

    /**
     * @return list<array{agente: string, total: int}>
     */
    private function loadAgentActivitySummary(int $tenantId): array
    {
        $agents   = (new UserModel())->forTenant($tenantId)->findAll();
        $agentMap = array_column($agents, 'nombre', 'id');

        $rows = (new ActivityModel())
            ->select('user_id, COUNT(*) AS total')
            ->forTenant($tenantId)
            ->groupBy('user_id')
            ->orderBy('total', 'DESC')
            ->findAll();

        $summary = [];
        foreach ($rows as $row) {
            $uid       = $row['user_id'] !== null ? (int) $row['user_id'] : null;
            $agentName = ($uid !== null && isset($agentMap[$uid])) ? (string) $agentMap[$uid] : 'Sistema';
            $summary[] = [
                'agente' => $agentName,
                'total'  => (int) $row['total'],
            ];
        }

        return $summary;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadRecentActivities(int $tenantId): array
    {
        return (new ActivityModel())
            ->select('activities.id, activities.tipo, activities.detalle, activities.created_at, activities.prospect_id, prospects.nombre AS prospect_nombre, users.nombre AS agent_nombre')
            ->join('prospects', 'prospects.id = activities.prospect_id', 'left')
            ->join('users', 'users.id = activities.user_id', 'left')
            ->forTenant($tenantId)
            ->orderBy('activities.id', 'DESC')
            ->limit(10)
            ->findAll();
    }
}
