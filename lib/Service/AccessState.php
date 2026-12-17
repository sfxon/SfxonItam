<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCP\IUserSession;

/**
 * Everything the views need to know about the rights of the current user. The controllers hand it to the page
 * with the initial state ("permissions"), so the views never have to ask the server for it.
 *
 *  - isSuperadmin / canManage: rights administration
 *  - modules:       module key => {read, write, delete}  (menu, buttons, purchase panel, ...)
 *  - moduleByRoute: URL route of an entity => module key
 *  - moduleLabels:  module key => label (texts like "No read permission for ...")
 *  - fieldTargets:  foreign key property => module key it points to (explicit, from the field definitions)
 *  - entity:        only on list/editor pages: {key, lockedFilters} of the page's entity, from its controller
 */
class AccessState
{
    public function __construct(
        private IUserSession $userSession,
        private PermissionService $permissionService,
        private ModuleCatalog $moduleCatalog,
        private ForeignKeyAccess $foreignKeyAccess,
    ) {
    }

    /**
     * @param array<string, mixed>|null $entity what the controller knows about the page's entity (key, lockedFilters)
     * @return array<string, mixed>
     */
    public function build(?array $entity = null): array
    {
        $user = $this->userSession->getUser();

        if ($user === null) {
            return [];
        }

        $modules = $this->moduleCatalog->all();

        return $this->permissionService->getEffectivePermissions($user, array_keys($modules)) + [
            'moduleByRoute' => $this->moduleCatalog->routes(),
            'moduleLabels' => $modules,
            'fieldTargets' => $this->foreignKeyAccess->fieldTargets(),
            'entity' => $entity,
        ];
    }
}
