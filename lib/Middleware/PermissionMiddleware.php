<?php declare(strict_types=1);

namespace OCA\SfxonItam\Middleware;

use OCA\SfxonItam\AppInfo\Application;
use OCA\SfxonItam\Attribute\RequiresAppAccess;
use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Attribute\RequiresPermissionManagement;
use OCA\SfxonItam\Exception\PermissionDeniedException;
use OCA\SfxonItam\Service\PermissionService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Middleware;
use OCP\IL10N;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * Checks #[RequiresPermission] / #[RequiresPermissionManagement] on every controller method of the app.
 */
class PermissionMiddleware extends Middleware
{
    public function __construct(
        private IUserSession $userSession,
        private PermissionService $permissionService,
        private IL10N $l,
        private LoggerInterface $logger,
    ) {
    }

    public function beforeController($controller, $methodName): void
    {
        $method = new \ReflectionMethod($controller, $methodName);
        $permission = $method->getAttributes(RequiresPermission::class);
        $management = $method->getAttributes(RequiresPermissionManagement::class);
        $appAccess = $method->getAttributes(RequiresAppAccess::class);

        if ($permission === [] && $management === [] && $appAccess === []) {
            // Fail closed: a route opened for non-admins (#[NoAdminRequired]) MUST declare what it needs.
            if ($method->getAttributes(NoAdminRequired::class) !== []) {
                throw new PermissionDeniedException(
                    'the route is open for non-admins (#[NoAdminRequired]) but declares no permission '
                    . '(#[RequiresPermission], #[RequiresAppAccess] or #[RequiresPermissionManagement])'
                );
            }
            // Without NoAdminRequired, Nextcloud itself restricts the route to admins.
            return;
        }

        $user = $this->userSession->getUser();

        if ($user === null) {
            throw new PermissionDeniedException('not logged in');
        }

        if ($appAccess !== [] && !$this->permissionService->hasAppAccess($user)) {
            throw new PermissionDeniedException('the user has no right in the app at all');
        }

        if ($management !== [] && !$this->permissionService->canManagePermissions($user)) {
            throw new PermissionDeniedException('the user may not manage the rights');
        }

        // All declared permissions are required (a route can touch several modules).
        foreach ($permission as $attribute) {
            /** @var RequiresPermission $required */
            $required = $attribute->newInstance();

            if (!$this->permissionService->can($user, $required->module, $required->level)) {
                throw new PermissionDeniedException(sprintf('missing right "%s" on module "%s"', $required->level, $required->module));
            }
        }
    }

    public function afterException($controller, $methodName, \Exception $exception): Response
    {
        if (!$exception instanceof PermissionDeniedException) {
            throw $exception;
        }

        // The user only gets the general message. The reason goes to the log (level info; a route without
        // declaration is a programming error and is logged as warning).
        $this->logger->log(
            str_contains($exception->getReason(), '#[NoAdminRequired]') ? \Psr\Log\LogLevel::WARNING : \Psr\Log\LogLevel::INFO,
            'Access denied for ' . ($this->userSession->getUser()?->getUID() ?? '-') . ' on ' . $controller::class . '::' . $methodName . ': ' . $exception->getReason(),
            ['app' => Application::APP_ID]
        );

        $message = $this->l->t('You do not have the permission to use this function. Please contact your administrator.');

        if ($this->returnsPage(new \ReflectionMethod($controller, $methodName))) {
            $response = new TemplateResponse('core', '403', ['message' => $message], 'guest');
            $response->setStatus(Http::STATUS_FORBIDDEN);
            return $response;
        }

        return new JSONResponse(['status' => 'error', 'message' => $message], Http::STATUS_FORBIDDEN);
    }

    /**
     * True if the route renders a page (TemplateResponse, also inside a union like TemplateResponse|NotFoundResponse),
     * so that a denied user gets the 403 page instead of JSON.
     */
    private function returnsPage(\ReflectionMethod $method): bool
    {
        $type = $method->getReturnType();
        $types = $type instanceof \ReflectionUnionType ? $type->getTypes() : [$type];

        foreach ($types as $candidate) {
            if ($candidate instanceof \ReflectionNamedType && $candidate->getName() === TemplateResponse::class) {
                return true;
            }
        }

        return false;
    }
}