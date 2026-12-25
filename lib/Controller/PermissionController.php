<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\AppInfo\Application;
use OCA\SfxonItam\Attribute\RequiresPermissionManagement;
use OCA\SfxonItam\Db\Permission;
use OCA\SfxonItam\Service\ModuleCatalog;
use OCA\SfxonItam\Service\PermissionService;
use OCA\SfxonItam\Validator\PermissionValidator;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;

/**
 * The permission administration (superadmins + rights matrix).
 * Access: superadmins; Nextcloud admins as long as no superadmin is defined (see PermissionService).
 *
 * @psalm-suppress UnusedClass
 */
class PermissionController extends Controller
{
    use ProvidesAccessState;

    private const SEARCH_LIMIT = 25;

    public function __construct(
        string $appName,
        IRequest $request,
        private PermissionService $permissionService,
        private PermissionValidator $validator,
        private ModuleCatalog $moduleCatalog,
        private IUserSession $userSession,
        private IUserManager $userManager,
        private IGroupManager $groupManager,
        private IInitialState $initialState,
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * The administration page. The current configuration is delivered with the page (initial state
     * "permissionAdmin"), the page does not load it afterwards.
     * Not configured yet: the current user is the suggested superadmin.
     */
    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermissionManagement]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/permission')]
    public function index(): TemplateResponse
    {
        $this->provideAccessState($this->initialState);
        $this->initialState->provideInitialState('permissionAdmin', $this->adminState());

        return new TemplateResponse(Application::APP_ID, 'permission/editor');
    }

    /**
     * Live search for users and groups to pick as superadmin or rights holder.
     * (The only request of the page that cannot be avoided: the result depends on what is typed.)
     */
    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermissionManagement]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/permission/principals')]
    public function principals(string $search = ''): JSONResponse
    {
        $users = array_map(
            fn (IUser $user): array => $this->userData($user),
            array_values($this->userManager->searchDisplayName($search, self::SEARCH_LIMIT))
        );
        $groups = array_map(
            static fn ($group): array => ['id' => $group->getGID(), 'displayName' => $group->getDisplayName()],
            array_values($this->groupManager->search($search, self::SEARCH_LIMIT))
        );

        return new JSONResponse(['status' => 'ok', 'users' => $users, 'groups' => $groups]);
    }

    /**
     * Expects: superadmins: string[] (user ids), entries: [{principalType, principalId, module, canRead, canWrite, canDelete}],
     * The saving user must be part of the superadmins, so nobody can remove himself.
     */
    #[NoAdminRequired]
    #[RequiresPermissionManagement]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/permission/save')]
    public function save(): DataResponse
    {
        $result = $this->validator->validate(
            $this->request->getParam('superadmins', []),
            $this->request->getParam('entries', []),
            $this->userSession->getUser(),
        );

        if (!$result['valid']) {
            return new DataResponse(['status' => 'error', 'errors' => $result['errors']], Http::STATUS_UNPROCESSABLE_ENTITY);
        }

        $this->permissionService->save($result['superadmins'], $result['entries']);

        return new DataResponse(['status' => 'ok']);
    }

    /** @return array<string, mixed> */
    private function adminState(): array
    {
        $current = $this->userSession->getUser();
        $configured = $this->permissionService->isConfigured();
        $superadminIds = $configured ? $this->permissionService->getSuperadmins() : [$current->getUID()];
        $entries = $this->permissionService->getAll();
        $modules = $this->moduleCatalog->all();

        return [
            'configured' => $configured,
            'currentUser' => $this->userData($current),
            'superadmins' => array_values(array_map(fn (string $uid): array => $this->userDataById($uid), $superadminIds)),
            'principals' => $this->principalsOf($entries),
            'entries' => $entries,
            'modules' => array_map(
                static fn (string $key, string $label): array => ['key' => $key, 'label' => $label],
                array_keys($modules),
                array_values($modules),
            ),
        ];
    }

    /**
     * Users and groups that have at least one entry, with names for display.
     *
     * @param Permission[] $entries
     * @return array<int, array{type: string, id: string, displayName: string}>
     */
    private function principalsOf(array $entries): array
    {
        $principals = [];

        foreach ($entries as $entry) {
            $key = $entry->getPrincipalType() . '|' . $entry->getPrincipalId();

            if (isset($principals[$key])) {
                continue;
            }

            $id = $entry->getPrincipalId();

            if ($entry->getPrincipalType() === Permission::TYPE_USER) {
                $displayName = $this->userManager->get($id)?->getDisplayName() ?? $id;
            } else {
                $displayName = $this->groupManager->get($id)?->getDisplayName() ?? $id;
            }

            $principals[$key] = ['type' => $entry->getPrincipalType(), 'id' => $id, 'displayName' => $displayName];
        }

        return array_values($principals);
    }

    /** @return array{uid: string, displayName: string} */
    private function userData(IUser $user): array
    {
        return ['uid' => $user->getUID(), 'displayName' => $user->getDisplayName()];
    }

    /** @return array{uid: string, displayName: string} */
    private function userDataById(string $uid): array
    {
        $user = $this->userManager->get($uid);

        return $user !== null ? $this->userData($user) : ['uid' => $uid, 'displayName' => $uid];
    }
}
