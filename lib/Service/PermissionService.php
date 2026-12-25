<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\AppInfo\Application;
use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Db\Permission;
use OCA\SfxonItam\Db\PermissionMapper;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUser;

/**
 * Decision rules:
 *  1. Superadmins (app config "superadmins", editable in the UI by superadmins or via occ) can do everything.
 *  2. No superadmin defined = system not configured: Nextcloud admins can do everything, everybody else nothing.
 *  3. Configured: rights come ONLY from the matrix (single users + groups, combined as union). Nextcloud admins
 *     get no special treatment then, so they can be restricted like everybody else.
 *  4. write and delete imply read.
 *
 * Emptying the superadmin list (occ sfxonitam:superadmin:remove) puts the system back into "not configured";
 * the stored matrix is kept but ignored until a superadmin saves again.
 */
class PermissionService
{
    private const CONFIG_SUPERADMINS = 'superadmins';

    /** @var Permission[]|null */
    private ?array $rows = null;
    /** @var string[]|null */
    private ?array $superadmins = null;
    /** @var array<string, string[]> */
    private array $groupIds = [];

    public function __construct(
        private PermissionMapper $mapper,
        private IGroupManager $groupManager,
        private IAppConfig $appConfig,
    ) {
    }

    /** @return string[] */
    public function getSuperadmins(): array
    {
        if ($this->superadmins === null) {
            $stored = $this->appConfig->getValueArray(Application::APP_ID, self::CONFIG_SUPERADMINS, []);
            $this->superadmins = array_values(array_unique(array_filter(
                array_map('strval', $stored),
                static fn (string $uid): bool => $uid !== ''
            )));
        }

        return $this->superadmins;
    }

    /** @param string[] $uids */
    public function setSuperadmins(array $uids): void
    {
        $uids = array_values(array_unique(array_map('strval', $uids)));
        $this->appConfig->setValueArray(Application::APP_ID, self::CONFIG_SUPERADMINS, $uids);
        $this->superadmins = $uids;
    }

    public function isConfigured(): bool
    {
        return $this->getSuperadmins() !== [];
    }

    public function isSuperadmin(IUser $user): bool
    {
        return in_array($user->getUID(), $this->getSuperadmins(), true);
    }

    /** Access to the permission administration itself. */
    public function canManagePermissions(IUser $user): bool
    {
        if ($this->isSuperadmin($user)) {
            return true;
        }

        return !$this->isConfigured() && $this->groupManager->isAdmin($user->getUID());
    }

    public function can(IUser $user, string $module, string $level): bool
    {
        if ($this->isSuperadmin($user)) {
            return true;
        }

        if (!$this->isConfigured()) {
            return $this->groupManager->isAdmin($user->getUID());
        }

        $uid = $user->getUID();
        $groupIds = $this->groupIdsOf($user);

        foreach ($this->rows() as $row) {
            if ($row->getModule() !== $module) {
                continue;
            }

            if ($this->appliesTo($row, $uid, $groupIds) && $this->grants($row, $level)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Does the user have any right in the app at all? (see RequiresAppAccess)
     */
    public function hasAppAccess(IUser $user): bool
    {
        if ($this->isSuperadmin($user)) {
            return true;
        }

        if (!$this->isConfigured()) {
            return $this->groupManager->isAdmin($user->getUID());
        }

        $uid = $user->getUID();
        $groupIds = $this->groupIdsOf($user);

        foreach ($this->rows() as $row) {
            if ($this->appliesTo($row, $uid, $groupIds) && $this->grants($row, RequiresPermission::READ)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Effective rights of a user, handed to the frontend (to hide buttons). The server stays authoritative.
     *
     * @param string[] $modules
     * @return array{isSuperadmin: bool, canManage: bool, modules: array<string, array{read: bool, write: bool, delete: bool}>}
     */
    public function getEffectivePermissions(IUser $user, array $modules): array
    {
        $result = [];

        foreach ($modules as $module) {
            $result[$module] = [
                'read' => $this->can($user, $module, RequiresPermission::READ),
                'write' => $this->can($user, $module, RequiresPermission::WRITE),
                'delete' => $this->can($user, $module, RequiresPermission::DELETE),
            ];
        }

        return [
            'isSuperadmin' => $this->isSuperadmin($user),
            'canManage' => $this->canManagePermissions($user),
            'modules' => $result,
        ];
    }

    /**
     * A Nextcloud user was deleted: his rights are removed and he is no longer superadmin. If he was the last
     * superadmin the system is "not configured" again (Nextcloud admins have full access and can set it up anew),
     * instead of being locked for everybody.
     *
     * @return bool true if the user was a superadmin
     */
    public function forgetUser(string $uid): bool
    {
        $this->mapper->deleteByPrincipal(Permission::TYPE_USER, $uid);
        $this->rows = null;

        $superadmins = $this->getSuperadmins();

        if (!in_array($uid, $superadmins, true)) {
            return false;
        }

        $this->setSuperadmins(array_values(array_filter($superadmins, static fn (string $s): bool => $s !== $uid)));

        return true;
    }

    /** A Nextcloud group was deleted: its rights are removed. */
    public function forgetGroup(string $gid): void
    {
        $this->mapper->deleteByPrincipal(Permission::TYPE_GROUP, $gid);
        $this->rows = null;
    }

    /** @return Permission[] */
    public function getAll(): array
    {
        return $this->rows();
    }

    /**
     * Stores superadmins and the rights matrix. Input has to be validated (PermissionValidator) beforehand.
     *
     * @param string[] $superadmins
     * @param Permission[] $entries
     */
    public function save(array $superadmins, array $entries): void
    {
        $this->mapper->replaceAll($entries);
        $this->setSuperadmins($superadmins);
        $this->rows = null;
    }

    /** @param string[] $groupIds */
    private function appliesTo(Permission $row, string $uid, array $groupIds): bool
    {
        return match ($row->getPrincipalType()) {
            Permission::TYPE_USER => $row->getPrincipalId() === $uid,
            Permission::TYPE_GROUP => in_array($row->getPrincipalId(), $groupIds, true),
            default => false,
        };
    }

    private function grants(Permission $row, string $level): bool
    {
        return match ($level) {
            RequiresPermission::WRITE => $row->getCanWrite(),
            RequiresPermission::DELETE => $row->getCanDelete(),
            default => $row->getCanRead() || $row->getCanWrite() || $row->getCanDelete(),
        };
    }

    /** @return string[] */
    private function groupIdsOf(IUser $user): array
    {
        return $this->groupIds[$user->getUID()] ??= $this->groupManager->getUserGroupIds($user);
    }

    /** @return Permission[] */
    private function rows(): array
    {
        return $this->rows ??= $this->mapper->findAll();
    }
}
