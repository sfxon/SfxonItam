<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Definition\TransactionDocumentDefinition;
use OCA\SfxonItam\Service\DocumentUploadService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Files\InvalidPathException;
use OCP\Files\NotEnoughSpaceException;
use OCP\Files\NotPermittedException;
use OCP\IL10N;
use OCP\IRequest;

/**
 * Upload of a document (multipart field "file") with an optional file name ("fileName").
 * The returned fileId is stored as documentId of a transaction document.
 *
 * @psalm-suppress UnusedClass
 */
class DocumentUploadController extends Controller
{
    public function __construct(
        string $appName,
        IRequest $request,
        private readonly DocumentUploadService $documentUploadService,
        private readonly IL10N $l,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/transactionDocument/upload')]
    public function upload(?string $fileName = null): JSONResponse
    {
        $file = $this->request->getUploadedFile('file');

        if (!is_array($file)
            || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_string($file['tmp_name'] ?? null)
            || !is_string($file['name'] ?? null)
        ) {
            return $this->errorResponse($this->l->t('No file was uploaded.'), Http::STATUS_UNPROCESSABLE_ENTITY);
        }

        try {
            $stored = $this->documentUploadService->store($file['tmp_name'], $file['name'], $fileName);
        } catch (InvalidPathException) {
            return $this->errorResponse($this->l->t('The file name is not valid.'), Http::STATUS_UNPROCESSABLE_ENTITY);
        } catch (NotEnoughSpaceException) {
            return $this->errorResponse($this->l->t('Not enough storage space available.'), Http::STATUS_INSUFFICIENT_STORAGE);
        } catch (NotPermittedException) {
            return $this->errorResponse($this->l->t('The file could not be saved.'), Http::STATUS_FORBIDDEN);
        }

        return new JSONResponse([
            'status' => 'ok',
            'fileId' => $stored['fileId'],
            'fileName' => $stored['fileName'],
        ]);
    }

    private function errorResponse(string $message, int $status): JSONResponse
    {
        return new JSONResponse(['status' => 'error', 'errors' => [$message]], $status);
    }
}