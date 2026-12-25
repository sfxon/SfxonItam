<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Db\NumberRangeMapper;
use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Definition\DeviceDefinition;
use OCA\SfxonItam\Definition\DeviceTypeDefinition;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Definition\NumberRangeDefinition;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCA\SfxonItam\Service\NumberRangeService;
use OCP\AppFramework\Db\DoesNotExistException;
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
 * Uses the generic AbstractItamController flow. The number range specific rules (prefix checks,
 * locked fields after issuing) live in NumberRangeService::validateData(). Delete additionally
 * checks the default range and issued numbers before the DeleteGuard of the definition runs.
 *
 * @psalm-suppress UnusedClass
 */
class NumberRangeController extends AbstractItamController
{
    public function __construct(
        string $appName,
        IRequest $request,
        NumberRangeMapper $numberRangeMapper,
        private NumberRangeService $numberRangeService,
        CustomFieldService $customFieldService,
        ListViewSettingsService $listViewSettingsService,
        IInitialState $initialState,
        NumberRangeDefinition $definition,
        EntityRegistry $entityRegistry,
        DeleteGuardService $deleteGuardService,
    ) {
        parent::__construct(
            $appName,
            $request,
            $definition,
            $deleteGuardService,
            $numberRangeMapper,
            $entityRegistry,
            $initialState,
            $listViewSettingsService,
            $customFieldService,
            $numberRangeService
        );
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/number-range/')]
    public function index(): TemplateResponse
    {
        return $this->doIndex();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/number-range/list')]
    public function list(
        ?string $orderBy = null,
        string $direction = 'ASC',
        int $page = 1,
        int $limit = 25,
        ?array $filters = null,
    ): JSONResponse {
        return $this->doList($orderBy, $direction, $page, $limit, $filters);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/number-range/detail')]
    public function detail(): TemplateResponse
    {
        return $this->doDetail();
    }

    /** Next free number for a device type (or the default range). Read-only, reserves nothing. */
    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: DeviceDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/number-range/preview')]
    public function preview(?int $deviceTypeId = null): JSONResponse
    {
        try {
            return new JSONResponse(['status' => 'ok'] + $this->numberRangeService->preview($deviceTypeId));
        } catch (\RuntimeException $e) {
            return new JSONResponse(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /** Live prefix validation for the editor. */
    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/number-range/check-prefix')]
    public function checkPrefix(string $prefix = '', ?int $id = null): JSONResponse
    {
        $error = $this->numberRangeService->validatePrefix($prefix, $id);

        return new JSONResponse([
            'valid' => $error === null,
            'message' => $error,
            'normalized' => NumberRangeService::normalizePrefix($prefix),
        ]);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/number-range/{id}/usage')]
    public function usage(int $id): JSONResponse
    {
        try {
            $usage = $this->numberRangeService->getUsage($id);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        // The usage lists device types (names) and is derived from existing device identifiers. Without read right on
        // those modules neither is delivered; the editor shows a lock for the list and makes no suggestion.
        $access = $this->foreignKeyAccess();

        return new JSONResponse([
            'status' => 'ok',
            'range' => $usage['range'],
            'deviceTypes' => $access->isReadable(DeviceTypeDefinition::KEY) ? $usage['deviceTypes'] : [],
            'nextNumber' => $usage['nextNumber'],
            'highestExisting' => $access->isReadable(DeviceDefinition::KEY) ? $usage['highestExisting'] : null,
        ]);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/number-range/{id}/default')]
    public function makeDefault(int $id): JSONResponse
    {
        try {
            $range = $this->numberRangeService->setDefault($id);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        return new JSONResponse(['status' => 'ok', 'range' => $range]);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/number-range/save')]
    public function save(): DataResponse
    {
        return $this->doUpsert();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/number-range/{id}')]
    public function show(int $id): JSONResponse
    {
        return $this->doShow($id);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/number-range/{id}')]
    public function update(int $id): DataResponse
    {
        return $this->doUpsert($id);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: NumberRangeDefinition::KEY, level: RequiresPermission::DELETE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'DELETE', url: '/number-range/{id}')]
    public function delete(int $id): JSONResponse
    {
        try {
            $blocker = $this->numberRangeService->getDeleteBlocker($id);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        if ($blocker !== null) {
            return $this->deleteViolationResponse($blocker);
        }

        // Device types still using the range are blocked by the DeleteGuard in NumberRangeDefinition.
        return $this->doDelete($id);
    }
}