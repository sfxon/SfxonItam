<?php declare(strict_types=1);

namespace OCA\SfxonItam\Listener;

use OCA\SfxonItam\AppInfo\Application;
use OCA\SfxonItam\Service\PermissionService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Group\Events\GroupDeletedEvent;
use OCP\User\Events\UserDeletedEvent;
use Psr\Log\LoggerInterface;

/**
 * Keeps the rights clean: a deleted user or group loses all rights, a deleted superadmin is removed from the
 * superadmin list. Rights are bound to the user id / group name, so without this a new user or group with the same
 * name would inherit the old rights.
 *
 * @template-implements IEventListener<UserDeletedEvent|GroupDeletedEvent>
 */
class PrincipalDeletedListener implements IEventListener
{
    public function __construct(
        private PermissionService $permissionService,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof UserDeletedEvent) {
            $uid = $event->getUser()->getUID();

            if ($this->permissionService->forgetUser($uid) && !$this->permissionService->isConfigured()) {
                // Not a rights log, but a state change nobody should miss: without superadmins the system is open
                // for Nextcloud admins again.
                $this->logger->warning(
                    'The last superadmin of IT Assets (' . $uid . ') was deleted. The rights system is not configured anymore: Nextcloud admins have full access until new superadmins are set.',
                    ['app' => Application::APP_ID]
                );
            }

            return;
        }

        if ($event instanceof GroupDeletedEvent) {
            $this->permissionService->forgetGroup($event->getGroup()->getGID());
        }
    }
}