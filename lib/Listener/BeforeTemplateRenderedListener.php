<?php declare(strict_types=1);

namespace OCA\SfxonItam\Listener;

use OCA\SfxonItam\AppInfo\Application;
use OCA\SfxonItam\Service\ModuleCatalog;
use OCA\SfxonItam\Service\PermissionService;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Hands the rights of the current user to the frontend (loadState('sfxonitam', 'permissions')) on every page of the
 * app, without having to touch each controller. Used only to show/hide buttons; the server enforces the rights.
 *
 * @template-implements IEventListener<BeforeTemplateRenderedEvent>
 */
class BeforeTemplateRenderedListener implements IEventListener
{
    public function __construct(
        private IInitialState $initialState,
        private IUserSession $userSession,
        private IRequest $request,
        private PermissionService $permissionService,
        private ModuleCatalog $moduleCatalog,
    ) {
    }

    public function handle(Event $event): void
    {
        if (!$event instanceof BeforeTemplateRenderedEvent) {
            return;
        }

        $path = $this->request->getPathInfo();

        if (!is_string($path) || !str_starts_with($path, '/apps/' . Application::APP_ID)) {
            return;
        }

        $user = $this->userSession->getUser();

        if ($user === null) {
            return;
        }

        $this->initialState->provideInitialState(
            'permissions',
            $this->permissionService->getEffectivePermissions($user, array_keys($this->moduleCatalog->all()))
            + ['moduleByRoute' => $this->moduleCatalog->routes()]
        );
    }
}
