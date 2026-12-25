<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Attribute\RequiresAppAccess;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;
use OCA\SfxonItam\Service\FileMetaService;

/**
 * @psalm-suppress UnusedClass
 */
class FileController extends Controller
{
    private const MAX_META_IDS = 200;

    public function __construct(
        string $appName,
        IRequest $request,
        private readonly FileMetaService $fileMetaService,
        private readonly IUserSession $userSession,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresAppAccess]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/file/{fileId}/meta')]
    public function meta(int $fileId): JSONResponse
    {
        $user = $this->userSession->getUser();

        if ($user === null) {
            return new JSONResponse(
                ['status' => 'error', 'message' => 'Not authenticated'],
                Http::STATUS_UNAUTHORIZED
            );
        }

        $meta = $this->fileMetaService->getFileMeta($user->getUID(), $fileId);

        if ($meta === null) {
            return new JSONResponse(
                ['status' => 'error', 'message' => 'File not found'],
                Http::STATUS_NOT_FOUND
            );
        }

        return new JSONResponse([
            'status' => 'success',
            'file' => $meta,
        ]);
    }

    /**
     * Meta data of several files in one request: GET /file/metas?ids[]=12&ids[]=15
     * Response: {"status": "success", "files": {"12": {...}, "15": null}}, null = missing or not accessible.
     */
    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresAppAccess]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/file/metas')]
    public function metas(array $ids = []): JSONResponse
    {
        $user = $this->userSession->getUser();

        if ($user === null) {
            return new JSONResponse(
                ['status' => 'error', 'message' => 'Not authenticated'],
                Http::STATUS_UNAUTHORIZED
            );
        }

        $fileIds = [];

        foreach ($ids as $id) {
            if ((is_int($id) || (is_string($id) && ctype_digit($id))) && (int)$id > 0) {
                $fileIds[(int)$id] = (int)$id;
            }
        }

        if (count($fileIds) > self::MAX_META_IDS) {
            return new JSONResponse(
                ['status' => 'error', 'message' => 'Too many files requested'],
                Http::STATUS_UNPROCESSABLE_ENTITY
            );
        }

        return new JSONResponse([
            'status' => 'success',
            'files' => $this->fileMetaService->getFileMetas($user->getUID(), array_values($fileIds)),
        ]);
    }
}