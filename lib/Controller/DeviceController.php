<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Db\DeviceMapper;
use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Definition\DeviceDefinition;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
use OCA\SfxonItam\Service\DeviceService;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCA\SfxonItam\Service\NumberRangeService;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;

/**
 * @psalm-suppress UnusedClass
 */
class DeviceController extends AbstractItamController
{
    private ?string $allocatedNumber = null;

    public function __construct(
        string $appName,
        IRequest $request,
        DeviceMapper $deviceMapper,
        DeviceService $deviceService,
        CustomFieldService $customFieldService,
        ListViewSettingsService $listViewSettingsService,
        IInitialState $initialState,
        DeviceDefinition $definition,
        EntityRegistry $entityRegistry,
        DeleteGuardService $deleteGuardService,
        private NumberRangeService $numberRangeService)
    {
        parent::__construct(
            $appName,
            $request,
            $definition,
            $deleteGuardService,
            $deviceMapper,
            $entityRegistry,
            $initialState,
            $listViewSettingsService,
            $customFieldService,
            $deviceService
        );
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: DeviceDefinition::KEY, level: RequiresPermission::DELETE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'DELETE', url: '/device/{id}')]
    public function delete(int $id): JSONResponse
    {
        return $this->doDelete($id);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: DeviceDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/device/detail')]
    public function detail(): TemplateResponse
    {
        return $this->doDetail();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: DeviceDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/')]
    public function index(): TemplateResponse
    {
        return $this->doIndex();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: DeviceDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/device/list')]
    public function list(
        ?string $orderBy = null,
        string $direction = 'ASC',
        int $page = 1,
        int $limit = 25,
        ?array $filters = null,): JSONResponse
    {
        return $this->doList($orderBy, $direction, $page, $limit, $filters);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: DeviceDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/device/save')]
    public function save(): DataResponse
    {
        return $this->upsertWithNumber(null);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: DeviceDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/device/{id}')]
    public function show(int $id): JSONResponse
    {
        return $this->doShow($id);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: DeviceDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/device/{id}')]
    public function update(int $id): DataResponse
    {
        return $this->upsertWithNumber($id);
    }

    /**
     * autoNumber = true:  the identifier (name) is drawn from the number range of the selected
     *                     device type (or the default range) inside the save transaction.
     *                     If validation or saving fails, the counter is rolled back.
     * autoNumber = false: the identifier entered by the user is used; it only has to be unique.
     *
     * On update, autoNumber is used by the "Assign number" button for devices without an identifier.
     */
    private function upsertWithNumber(?int $id): DataResponse
    {
        $autoNumber = filter_var($this->request->getParam('autoNumber', false), FILTER_VALIDATE_BOOLEAN);

        if (!$autoNumber) {
            $name = trim((string)$this->request->getParam('name', ''));

            if ($this->numberRangeService->isDeviceNameTaken($name, $id)) {
                return $this->validationErrorResponse(['name' => $this->numberRangeService->deviceNameTakenMessage()]);
            }

            return $this->doUpsert($id);
        }

        $deviceTypeId = $this->request->getParam('deviceTypeId');
        $deviceTypeId = ($deviceTypeId === null || $deviceTypeId === '') ? null : (int)$deviceTypeId;

        try {
            return $this->numberRangeService->runWithNumber(
                $deviceTypeId,
                function (string $number) use ($id): DataResponse {
                    $this->allocatedNumber = $number;
                    return $this->doUpsert($id);
                },
                static fn (DataResponse $response): bool =>
                    $response->getStatus() < 400 && (($response->getData()['status'] ?? null) !== 'error'),
            );
        } catch (\RuntimeException $e) {
            // e.g. no default number range: shown at the identifier field.
            return $this->validationErrorResponse(['name' => $e->getMessage()]);
        } finally {
            $this->allocatedNumber = null;
        }
    }

    /**
     * Accepts a decimal comma for the quantity ("2,5"), so that the validator and the type cast see "2.5".
     * Without this, castRequestValue() would silently turn "2,5" into null.
     */
    protected function preProcessParams(array $params, ?int $id): array
    {
        if (isset($params['quantity']) && is_string($params['quantity'])) {
            $params['quantity'] = str_replace(',', '.', trim($params['quantity']));
        }

        if ($this->allocatedNumber !== null) {
            // Only in automatic mode (autoNumber = true): the number drawn from the number range replaces
            // the empty name the client sent.
            $params['name'] = $this->allocatedNumber;
        } elseif (isset($params['name']) && is_string($params['name'])) {
            // Manual mode: the identifier typed by the user is kept as entered, only surrounding spaces are removed,
            // so that it matches what the duplicate check in upsertWithNumber() compared.
            $params['name'] = trim($params['name']);
        }
        unset($params['autoNumber']);

        return $params;
    }
}
