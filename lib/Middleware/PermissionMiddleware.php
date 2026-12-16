<?php declare(strict_types=1);

namespace OCA\SfxonItam\Middleware;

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

/**
 * Checks #[RequiresPermission] / #[RequiresPermissionManagement] on every controller method of the app.
 */
class PermissionMiddleware extends Middleware
{
    public function __construct(
        private IUserSession $userSession,
        private PermissionService $permissionService,
        private IL10N $l,
    ) {
    }

    public function beforeController($controller, $methodName): void
    {
        $method = new \ReflectionMethod($controller, $methodName);
        $permission = $method->getAttributes(RequiresPermission::class);
        $management = $method->getAttributes(RequiresPermissionManagement::class);

        if ($permission === [] && $management === []) {
            // Fail closed: a route opened for non-admins (#[NoAdminRequired]) MUST declare what it needs.
            if ($method->getAttributes(NoAdminRequired::class) !== []) {
                throw new PermissionDeniedException();
            }
            // Without NoAdminRequired, Nextcloud itself restricts the route to admins.
            return;
        }

        $user = $this->userSession->getUser();

        if ($user === null) {
            throw new PermissionDeniedException();
        }

        if ($management !== [] && !$this->permissionService->canManagePermissions($user)) {
            throw new PermissionDeniedException();
        }

        if ($permission !== []) {
            /** @var RequiresPermission $required */
            $required = $permission[0]->newInstance();

            if (!$this->permissionService->can($user, $required->module, $required->level)) {
                throw new PermissionDeniedException();
            }
        }
    }

    public function afterException($controller, $methodName, \Exception $exception): Response
    {
        if (!$exception instanceof PermissionDeniedException) {
            throw $exception;
        }

        $message = $this->l->t('You do not have the permission to use this function. Please contact your administrator.');

        $returnType = (new \ReflectionMethod($controller, $methodName))->getReturnType();
        $isPage = $returnType instanceof \ReflectionNamedType && $returnType->getName() === TemplateResponse::class;

        if ($isPage) {
            $response = new TemplateResponse('core', '403', ['message' => $message], 'guest');
            $response->setStatus(Http::STATUS_FORBIDDEN);
            return $response;
        }

        return new JSONResponse(['status' => 'error', 'message' => $message], Http::STATUS_FORBIDDEN);
    }
}
