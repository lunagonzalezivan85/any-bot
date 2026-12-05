<?php

namespace App\Libraries;

use App\Models\KnowledgeDocModel;
use App\Models\ProductModel;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Base de conocimiento del tenant (CU-J2, CU-J3): textos, archivos, borradores web e indexación en el motor.
 */
class KnowledgeBase
{
    public const MAX_BYTES = 5242880; // 5 MB

    private const UPLOAD_TYPES = [
        'pdf' => ['mimes' => ['application/pdf'], 'tipo' => 'pdf'],
        'txt' => ['mimes' => ['text/plain'], 'tipo' => 'doc'],
    ];

    public function __construct(private AgentsClient $client = new AgentsClient())
    {
    }

    /**
     * FAQ (titulo = pregunta, contenido = respuesta) o texto libre, activo de inmediato.
     *
     * @return array{id: int, indexed: bool}
     */
    public function createText(int $tenantId, string $tipo, string $titulo, string $contenido): array
    {
        $id = (int) (new KnowledgeDocModel())->insert([
            'tenant_id' => $tenantId, 'tipo' => $tipo, 'titulo' => $titulo,
            'contenido' => $contenido, 'estado' => 'activo',
        ]);

        return ['id' => $id, 'indexed' => $this->index($tenantId, $id)];
    }

    public function validateUpload(?UploadedFile $file): ?string
    {
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return 'Archivo inválido o dañado.';
        }
        if ($file->getSize() > self::MAX_BYTES) {
            return 'El archivo supera el máximo de 5 MB.';
        }
        $type = self::UPLOAD_TYPES[strtolower($file->getClientExtension())] ?? null;
        if (! $type || ! in_array(strtolower((string) $file->getMimeType()), $type['mimes'], true)) {
            return 'Solo se permiten archivos PDF o TXT.';
        }

        return null;
    }

    /**
     * Guarda el archivo fuera de public/. El TXT se copia a contenido; el PDF lo extrae el motor al indexar.
     *
     * @return array{id: int, indexed: bool}
     */
    public function storeUpload(int $tenantId, UploadedFile $file, string $titulo): array
    {
        $ext     = strtolower($file->getClientExtension());
        $relDir  = 'knowledge/' . $tenantId;
        $newName = $file->getRandomName();
        $file->move(WRITEPATH . 'uploads/' . $relDir, $newName);
        $fullPath = WRITEPATH . 'uploads/' . $relDir . '/' . $newName;

        $id = (int) (new KnowledgeDocModel())->insert([
            'tenant_id'    => $tenantId,
            'tipo'         => self::UPLOAD_TYPES[$ext]['tipo'],
            'titulo'       => $titulo,
            'contenido'    => $ext === 'txt' ? mb_convert_encoding((string) file_get_contents($fullPath), 'UTF-8', 'UTF-8, ISO-8859-1') : null,
            'archivo_path' => $relDir . '/' . $newName,
            'estado'       => 'activo',
        ]);

        return ['id' => $id, 'indexed' => $this->index($tenantId, $id)];
    }

    /**
     * Pide al motor extraer productos y FAQs de una URL y los guarda como borradores para revisión.
     *
     * @return array{ok: bool, error: ?string, products: int, faqs: int}
     */
    public function extractFromUrl(int $tenantId, string $url): array
    {
        $res = $this->client->extractUrl($tenantId, $url);
        if (! $res['ok']) {
            return ['ok' => false, 'error' => $res['error'], 'products' => 0, 'faqs' => 0];
        }

        $products = 0;
        foreach ((array) ($res['data']['products_draft'] ?? []) as $draft) {
            $data = is_array($draft) ? CatalogCsv::normalize($draft) : null;
            if ($data !== null && ! $this->skuExists($tenantId, $data['sku'])) {
                (new ProductModel())->insert(['tenant_id' => $tenantId, 'activo' => 0] + $data);
                $products++;
            }
        }

        $faqs = 0;
        foreach ((array) ($res['data']['faqs_draft'] ?? []) as $draft) {
            $q = trim((string) ($draft['pregunta'] ?? $draft['titulo'] ?? ''));
            $a = trim((string) ($draft['respuesta'] ?? $draft['contenido'] ?? ''));
            if ($q !== '' && $a !== '') {
                (new KnowledgeDocModel())->insert([
                    'tenant_id' => $tenantId, 'tipo' => 'faq', 'titulo' => mb_substr($q, 0, 255),
                    'contenido' => $a, 'fuente_url' => mb_substr($url, 0, 500), 'estado' => 'borrador',
                ]);
                $faqs++;
            }
        }

        return ['ok' => true, 'error' => null, 'products' => $products, 'faqs' => $faqs];
    }

    /**
     * @param array<string, mixed> $doc
     */
    public function approve(array $doc): bool
    {
        (new KnowledgeDocModel())->update($doc['id'], ['estado' => 'activo']);

        return $this->index((int) $doc['tenant_id'], (int) $doc['id']);
    }

    /**
     * @param array<string, mixed> $doc
     */
    public function delete(array $doc): void
    {
        if (! empty($doc['archivo_path'])) {
            $path = realpath(WRITEPATH . 'uploads/' . $doc['archivo_path']);
            $root = realpath(WRITEPATH . 'uploads/knowledge');
            if ($path && $root && str_starts_with($path, $root) && is_file($path)) {
                unlink($path);
            }
        }

        (new KnowledgeDocModel())->delete($doc['id']); // knowledge_chunks caen por FK CASCADE
    }

    /**
     * Indexación best-effort: si el motor está caído el doc queda guardado y se puede reindexar luego.
     */
    private function index(int $tenantId, int $docId): bool
    {
        return $this->client->ingestDoc($tenantId, $docId)['ok'];
    }

    private function skuExists(int $tenantId, ?string $sku): bool
    {
        return $sku !== null && (new ProductModel())->forTenant($tenantId)->where('sku', $sku)->countAllResults() > 0;
    }
}
