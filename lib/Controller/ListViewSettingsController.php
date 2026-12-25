<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Attribute\RequiresAppAccess;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

/**
 * @psalm-suppress UnusedClass
 */
class ListViewSettingsController extends OCSController
{
    public function __construct(
        string $appName,
        IRequest $request,
        private readonly ListViewSettingsService $listViewSettingsService
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    #[RequiresAppAccess]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/listview-settings/{listId}')]
    public function get(string $listId): DataResponse {
        return new DataResponse(['columns' => $this->listViewSettingsService->getColumnOrder($listId)]);
    }

    #[NoAdminRequired]
    #[RequiresAppAccess]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/listview-settings/{listId}')]
    public function update(string $listId, array $columns): DataResponse {
        if (!$this->listViewSettingsService->isValidViewId($listId) || !$this->listViewSettingsService->isAcceptableColumnOrder($columns)) {
            throw new OCSBadRequestException('Invalid list settings.');
        }

        $this->listViewSettingsService->saveColumnOrder($listId, $columns);
        return new DataResponse(['success' => true]);
    }

    #[NoAdminRequired]
    #[RequiresAppAccess]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/listview-settings/{viewId}/ui-state')]
    public function getUiState(string $viewId): DataResponse {
        return new DataResponse(['uiState' => $this->listViewSettingsService->getUiState($viewId)]);
    }

    #[NoAdminRequired]
    #[RequiresAppAccess]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/listview-settings/{viewId}/ui-state')]
    public function updateUiState(string $viewId, array $uiState): DataResponse {
        if (!$this->listViewSettingsService->isValidViewId($viewId)) {
            throw new OCSBadRequestException('Invalid view id.');
        }

        $this->listViewSettingsService->saveUiState($viewId, $uiState);
        return new DataResponse(['success' => true]);
    }
}