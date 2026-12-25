<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\AppInfo\Application;
use OCP\Config\IUserConfig;
use OCP\IUserSession;

class ListViewSettingsService
{
    /** The preference key is "listview_ui_state_" + id and must stay within the 64 characters of IUserConfig keys. */
    private const MAX_ID_LENGTH = 40;
    private const MAX_COLUMNS = 200;
    private const MAX_COLUMNS_JSON_BYTES = 20000;

    public function __construct(
        private IUserConfig $userConfig,
        private IUserSession $userSession,)
    {
    }

    /** List and view ids look like "device-list": letters, digits, "-" and "_" only. */
    public function isValidViewId(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{1,' . self::MAX_ID_LENGTH . '}$/', $id) === 1;
    }

    /**
     * Size limit for the column order (its structure is up to the frontend). Protects the preferences of the user
     * from arbitrary amounts of data.
     */
    public function isAcceptableColumnOrder(array $columns): bool
    {
        return count($columns) <= self::MAX_COLUMNS
            && strlen((string)json_encode($columns)) <= self::MAX_COLUMNS_JSON_BYTES;
    }

    public function getColumnOrder(string $listId): ?array
    {
        $userId = $this->userSession->getUser()?->getUID();

        if ($userId === null || !$this->isValidViewId($listId)) {
            return null;
        }

        if (!$this->userConfig->hasKey($userId, Application::APP_ID, $this->columnOrderKey($listId), lazy: true)) {
            return null;
        }

        return $this->userConfig->getValueArray(
            $userId,
            Application::APP_ID,
            $this->columnOrderKey($listId),
            default: [],
            lazy: true,
        );
    }

    public function saveColumnOrder(string $listId, array $columns): void
    {
        $userId = $this->userSession->getUser()?->getUID();

        if ($userId === null || !$this->isValidViewId($listId) || !$this->isAcceptableColumnOrder($columns)) {
            return;
        }

        $this->userConfig->setValueArray(
            $userId,
            Application::APP_ID,
            $this->columnOrderKey($listId),
            $columns,
            lazy: true,
        );
    }

    /**
     * @return array{filterSidebarOpen: bool, navigationOpen: bool}
     */
    public function getUiState(string $viewId): array
    {
        $userId = $this->userSession->getUser()?->getUID();

        if ($userId === null || !$this->isValidViewId($viewId)) {
            return $this->defaultUiState();
        }

        $state = $this->userConfig->getValueArray(
            $userId,
            Application::APP_ID,
            $this->uiStateKey($viewId),
            default: [],
            lazy: true,
        );

        return array_merge($this->defaultUiState(), $state);
    }

    /**
     * @param array{filterSidebarOpen?: mixed, navigationOpen?: mixed} $state
     */
    public function saveUiState(string $viewId, array $state): void
    {
        $userId = $this->userSession->getUser()?->getUID();

        if ($userId === null || !$this->isValidViewId($viewId)) {
            return;
        }

        $sanitized = [
            'filterSidebarOpen' => (bool)($state['filterSidebarOpen'] ?? true),
            'navigationOpen' => (bool)($state['navigationOpen'] ?? true),
        ];

        $this->userConfig->setValueArray(
            $userId,
            Application::APP_ID,
            $this->uiStateKey($viewId),
            $sanitized,
            lazy: true,
        );
    }

    private function defaultUiState(): array
    {
        return [
            'filterSidebarOpen' => true,
            'navigationOpen' => true,
        ];
    }

    private function columnOrderKey(string $listId): string
    {
        return 'listview_columns_' . $listId;
    }

    private function uiStateKey(string $viewId): string
    {
        return 'listview_ui_state_' . $viewId;
    }
}