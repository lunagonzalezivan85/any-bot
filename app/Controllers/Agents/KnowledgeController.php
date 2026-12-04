<?php

namespace App\Controllers\Agents;

use App\Libraries\KnowledgeBase;
use App\Libraries\TenantContext;
use App\Models\KnowledgeDocModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Base de conocimiento del tenant: FAQs, textos, archivos y extracción desde URL (CU-J2, CU-J3).
 */
class KnowledgeController extends BaseAgentsController
{
    private const NOT_INDEXED = ' El motor de agentes no está disponible: se indexará cuando vuelva a estar en línea.';

    public function index(): string
    {
        $docs = (new KnowledgeDocModel())
            ->forTenant(TenantContext::requireId())
            ->select('id, titulo, tipo, estado, fuente_url, archivo_path, created_at')
            ->select('LEFT(contenido, 200) AS extracto', false)
            ->orderBy('estado', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('agents/knowledge', [
            'title'     => 'Conocimiento — ARM',
            'activeNav' => 'knowledge',
            'drafts'    => array_values(array_filter($docs, static fn ($d) => $d['estado'] === 'borrador')),
            'docs'      => array_values(array_filter($docs, static fn ($d) => $d['estado'] === 'activo')),
        ]);
    }

    public function create(): ResponseInterface
    {
        if (! $this->validate([
            'tipo'      => 'required|in_list[faq,doc]',
            'titulo'    => 'required|min_length[3]|max_length[255]',
            'contenido' => 'required|min_length[3]|max_length[60000]',
        ])) {
            return $this->respondError('knowledge', $this->firstValidationError());
        }

        $res = (new KnowledgeBase())->createText(
            TenantContext::requireId(),
            (string) $this->request->getPost('tipo'),
            trim((string) $this->request->getPost('titulo')),
            trim((string) $this->request->getPost('contenido'))
        );

        return $this->respondSuccess('knowledge', 'Conocimiento guardado.' . ($res['indexed'] ? '' : self::NOT_INDEXED), $res);
    }

    public function upload(): ResponseInterface
    {
        if (! $this->validate(['titulo' => 'required|min_length[3]|max_length[255]'])) {
            return $this->respondError('knowledge', $this->firstValidationError());
        }
        $kb   = new KnowledgeBase();
        $file = $this->request->getFile('archivo');
        if ($error = $kb->validateUpload($file)) {
            return $this->respondError('knowledge', $error);
        }

        $res = $kb->storeUpload(TenantContext::requireId(), $file, trim((string) $this->request->getPost('titulo')));

        return $this->respondSuccess('knowledge', 'Archivo cargado.' . ($res['indexed'] ? '' : self::NOT_INDEXED), $res);
    }

    public function extract(): ResponseInterface
    {
        if (! $this->validate(['url' => 'required|max_length[500]|valid_url_strict[https,http]'])) {
            return $this->respondError('knowledge', 'Ingresa una URL válida que empiece con http:// o https://.');
        }

        $res = (new KnowledgeBase())->extractFromUrl(TenantContext::requireId(), trim((string) $this->request->getPost('url')));
        if (! $res['ok']) {
            return $this->respondError('knowledge', (string) $res['error'], 502);
        }

        return $this->respondSuccess('knowledge', sprintf(
            'Extracción lista: %d productos y %d FAQs en borrador. Revísalos y apruébalos antes de que el agente los use.',
            $res['products'],
            $res['faqs']
        ), $res);
    }

    public function approve(int $id): ResponseInterface
    {
        $doc = $this->findOwnedRecord(new KnowledgeDocModel(), $id);
        if (! $doc) {
            return $this->respondError('knowledge', 'Documento no encontrado.', 404);
        }

        $indexed = (new KnowledgeBase())->approve($doc);

        return $this->respondSuccess('knowledge', 'Borrador aprobado.' . ($indexed ? '' : self::NOT_INDEXED), ['id' => $id]);
    }

    public function delete(int $id): ResponseInterface
    {
        $doc = $this->findOwnedRecord(new KnowledgeDocModel(), $id);
        if (! $doc) {
            return $this->respondError('knowledge', 'Documento no encontrado.', 404);
        }

        (new KnowledgeBase())->delete($doc);

        return $this->respondSuccess('knowledge', 'Documento eliminado.', ['id' => $id]);
    }
}
