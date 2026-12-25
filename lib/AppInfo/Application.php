<?php declare(strict_types=1);

namespace OCA\SfxonItam\AppInfo;

use OCA\SfxonItam\Listener\PrincipalDeletedListener;
use OCA\SfxonItam\Middleware\PermissionMiddleware;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Group\Events\GroupDeletedEvent;
use OCP\User\Events\UserDeletedEvent;

class Application extends App implements IBootstrap {
    public const APP_ID = 'sfxonitam';

    /** @psalm-suppress PossiblyUnusedMethod */
    public function __construct() {
        parent::__construct(self::APP_ID);
    }

    public function register(IRegistrationContext $context): void {
        $context->registerMiddleware(PermissionMiddleware::class);

        // App internal rights management:
        // Delete user- or group- rights, when an account or group is deleted.
        $context->registerEventListener(UserDeletedEvent::class, PrincipalDeletedListener::class);
        $context->registerEventListener(GroupDeletedEvent::class, PrincipalDeletedListener::class);
    }

    public function boot(IBootContext $context): void {}
}
