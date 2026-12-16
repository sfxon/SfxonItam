<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\Permission;
use OCA\SfxonItam\Service\ModuleCatalog;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IUser;
use OCP\IUserManager;

class PermissionValidator
{
    private const MAX_ID_LENGTH = 64;

    public function __construct(
        private IUserManager $userManager,
        private IGroupManager $groupManager,
        private ModuleCatalog $moduleCatalog,
        private IL10N $l,
    ) {
    }

    /**
     * @return array{valid: bool, errors: array<string, string>, superadmins: string[], entries: Permission[]}
     */
    public function validate(mixed $superadmins, mixed $entries, IUser $actor): array
    {
        $errors = [];
        $uids = $this->normalizeSuperadmins($superadmins, $actor, $errors);
        $permissions = $this->normalizeEntries($entries, $errors);

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'superadmins' => $uids,
            'entries' => $permissions,
        ];
    }

    /**
     * @param array<string, string> $errors
     * @return string[]
     */
    private function normalizeSuperadmins(mixed $input, IUser $actor, array &$errors): array
    {
        if (!is_array($input)) {
            $errors['superadmins'] = $this->l->t('Please select at least one superadmin.');
            return [];
        }

        $uids = [];

        foreach ($input as $candidate) {
            $user = is_string($candidate) ? $this->userManager->get(trim($candidate)) : null;

            if ($user === null) {
                $errors['superadmins'] = $this->l->t('The user "%s" does not exist.', [is_string($candidate) ? $candidate : '?']);
                return [];
            }

            $uids[] = $user->getUID();
        }

        $uids = array_values(array_unique($uids));

        if ($uids === []) {
            $errors['superadmins'] = $this->l->t('Please select at least one superadmin.');
        } elseif (!in_array($actor->getUID(), $uids, true)) {
            // Self-protection: nobody can remove himself, so the list can never become one without the saving user.
            $errors['superadmins'] = $this->l->t('You cannot remove yourself from the superadmins.');
        }

        return $uids;
    }

    /**
     * @param array<string, string> $errors
     * @return Permission[]
     */
    private function normalizeEntries(mixed $input, array &$errors): array
    {
        if ($input === null || $input === '') {
            return [];
        }

        if (!is_array($input)) {
            $errors['entries'] = $this->l->t('The rights are invalid.');
            return [];
        }

        $merged = [];

        foreach ($input as $entry) {
            if (!is_array($entry)) {
                $errors['entries'] = $this->l->t('The rights are invalid.');
                return [];
            }

            $type = $entry['principalType'] ?? null;
            $id = is_string($entry['principalId'] ?? null) ? trim($entry['principalId']) : '';
            $module = $entry['module'] ?? null;

            if (!in_array($type, Permission::TYPES, true) || $id === '' || mb_strlen($id) > self::MAX_ID_LENGTH) {
                $errors['entries'] = $this->l->t('The rights are invalid.');
                return [];
            }

            if (!is_string($module) || !$this->moduleCatalog->has($module)) {
                $errors['entries'] = $this->l->t('The module "%s" does not exist.', [is_string($module) ? $module : '?']);
                return [];
            }

            if ($type === Permission::TYPE_USER) {
                $user = $this->userManager->get($id);
                if ($user === null) {
                    $errors['entries'] = $this->l->t('The user "%s" does not exist.', [$id]);
                    return [];
                }
                $id = $user->getUID();
            } elseif (!$this->groupManager->groupExists($id)) {
                $errors['entries'] = $this->l->t('The group "%s" does not exist.', [$id]);
                return [];
            }

            $write = filter_var($entry['canWrite'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $delete = filter_var($entry['canDelete'] ?? false, FILTER_VALIDATE_BOOLEAN);
            // write and delete imply read.
            $read = $write || $delete || filter_var($entry['canRead'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $key = $type . '|' . $id . '|' . $module;
            $current = $merged[$key] ?? ['type' => $type, 'id' => $id, 'module' => $module, 'r' => false, 'w' => false, 'd' => false];
            $merged[$key] = [
                'type' => $type, 'id' => $id, 'module' => $module,
                'r' => $current['r'] || $read,
                'w' => $current['w'] || $write,
                'd' => $current['d'] || $delete,
            ];
        }

        $permissions = [];

        foreach ($merged as $row) {
            if (!$row['r']) {
                continue; // no right at all: nothing to store
            }

            $permission = new Permission();
            $permission->setPrincipalType($row['type']);
            $permission->setPrincipalId($row['id']);
            $permission->setModule($row['module']);
            $permission->setCanRead($row['r']);
            $permission->setCanWrite($row['w']);
            $permission->setCanDelete($row['d']);
            $permissions[] = $permission;
        }

        return $permissions;
    }
}
