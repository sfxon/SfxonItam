<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\Node;
use OCP\Files\NotFoundException;

class FileMetaService
{
    public function __construct(
        private readonly IRootFolder $rootFolder,
    ) {
    }

    /**
     * @return array{id: int, name: string, mimetype: string, size: int, path: string}|null
     */
    public function getFileMeta(string $userId, int $fileId): ?array
    {
        return $this->getFileMetas($userId, [$fileId])[$fileId];
    }

    /**
     * Meta data of several files at once (one user folder lookup).
     *
     * @param list<int> $fileIds
     * @return array<int, array{id: int, name: string, mimetype: string, size: int, path: string}|null>
     *         Meta data by file id, null for files that do not exist or are not accessible.
     */
    public function getFileMetas(string $userId, array $fileIds): array
    {
        $result = array_fill_keys($fileIds, null);

        if ($fileIds === []) {
            return $result;
        }

        try {
            $userFolder = $this->rootFolder->getUserFolder($userId);
        } catch (NotFoundException) {
            return $result;
        }

        foreach (array_keys($result) as $fileId) {
            $nodes = $userFolder->getById($fileId);

            if (!empty($nodes)) {
                $result[$fileId] = $this->buildMeta($userFolder, $nodes[0], $fileId);
            }
        }

        return $result;
    }

    /**
     * @return array{id: int, name: string, mimetype: string, size: int, path: string}
     */
    private function buildMeta(Folder $userFolder, Node $node, int $fileId): array
    {
        return [
            'id' => $fileId,
            'name' => $node->getName(),
            'mimetype' => $node->getMimetype(),
            'size' => $node->getSize(),
            'path' => $userFolder->getRelativePath($node->getPath()) ?? '', // Path relative to the user path, e.g. "/ITAM-Images/foo.png".
        ];
    }

    /**
     * True if the file exists, is a file (no folder) and the user is allowed to read it.
     * Missing and forbidden files cannot be told apart on purpose.
     */
    public function isReadableFile(string $userId, int $fileId): bool
    {
        try {
            $nodes = $this->rootFolder->getUserFolder($userId)->getById($fileId);
        } catch (\Exception) {
            return false;
        }

        foreach ($nodes as $node) {
            if ($node instanceof File && $node->isReadable()) {
                return true;
            }
        }

        return false;
    }
}