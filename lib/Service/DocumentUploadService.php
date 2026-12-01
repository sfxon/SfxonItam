<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotPermittedException;
use OCP\IUserSession;

/**
 * Stores an uploaded document as a Nextcloud file in the folder "ITAM-Documents" of the current user
 * (counterpart of "ITAM-Images" for device images) and takes care of a safe, unique file name.
 */
class DocumentUploadService
{
    public const TARGET_FOLDER = 'ITAM-Documents';

    /** Stays below the usual 255 byte limit of file systems, which counts bytes, not characters. */
    private const MAX_FILE_NAME_BYTES = 250;
    private const MAX_EXTENSION_LENGTH = 20;
    private const MAX_ATTEMPTS = 1000;
    private const FALLBACK_BASE_NAME = 'document';

    public function __construct(
        private readonly IRootFolder $rootFolder,
        private readonly IUserSession $userSession,)
    {
    }

    /**
     * @param string $tmpPath Path of the uploaded temporary file
     * @param string $originalName File name as sent by the client; its extension is always kept
     * @param string|null $requestedName Optional name chosen by the user (without extension)
     * @return array{fileId: int, fileName: string}
     * @throws NotPermittedException
     * @throws \OCP\Files\InvalidPathException
     * @throws \OCP\Files\NotEnoughSpaceException
     */
    public function store(string $tmpPath, string $originalName, ?string $requestedName = null): array
    {
        $user = $this->userSession->getUser();

        if ($user === null) {
            throw new NotPermittedException('Not authenticated');
        }

        $folder = $this->getTargetFolder($this->rootFolder->getUserFolder($user->getUID()));

        [$originalBase, $extension] = $this->splitOriginalName($originalName);
        $baseName = $this->resolveBaseName($requestedName, $originalBase);

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $fileName = $this->composeFileName($baseName, $attempt === 1 ? '' : ' (' . $attempt . ')', $extension);

            if ($folder->nodeExists($fileName)) {
                continue;
            }

            $handle = fopen($tmpPath, 'rb');

            if ($handle === false) {
                throw new NotPermittedException('Uploaded file is not readable');
            }

            try {
                $node = $folder->newFile($fileName, $handle);
            } catch (\Exception $e) {
                // Somebody else may have taken the name in the meantime: try the next one.
                if ($folder->nodeExists($fileName)) {
                    continue;
                }

                throw $e;
            } finally {
                // Nextcloud closes the stream itself after writing.
                if (is_resource($handle)) {
                    fclose($handle);
                }
            }

            return ['fileId' => $node->getId(), 'fileName' => $node->getName()];
        }

        throw new NotPermittedException('No free file name found');
    }

    /**
     * Base name (without extension) of the new file: the user's name if there is one, otherwise the original name.
     * An extension typed by the user is ignored, the extension always comes from the uploaded file.
     */
    public function resolveBaseName(?string $requestedName, string $originalBase): string
    {
        $base = '';

        if ($requestedName !== null) {
            $base = $this->sanitize($requestedName);
            // Looks like an extension: up to 5 letters/digits with at least one letter ("Invoice.pdf", but not "No. 2026.03").
            $base = trim((string)preg_replace('/\.(?=[A-Za-z0-9]*[A-Za-z])[A-Za-z0-9]{1,5}$/', '', $base), ' .');
        }

        if ($base === '') {
            $base = $this->sanitize($originalBase);
        }

        return $base !== '' ? $base : self::FALLBACK_BASE_NAME;
    }

    /**
     * Removes path separators, control characters and the characters / \ : * ? " < > |, collapses whitespace
     * and trims spaces and dots at both ends.
     */
    public function sanitize(string $name): string
    {
        // Invalid UTF-8 sequences are replaced, otherwise the /u patterns below would fail.
        $name = mb_convert_encoding($name, 'UTF-8', 'UTF-8');
        $name = (string)preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', ' ', $name);
        $name = (string)preg_replace('/\s+/u', ' ', $name);

        return trim($name, ' .');
    }

    /**
     * Name + collision suffix + extension, shortened (the name, never the extension) to the maximum length.
     */
    public function composeFileName(string $baseName, string $suffix, string $extension): string
    {
        $extensionPart = $extension === '' ? '' : '.' . $extension;
        $maxBaseBytes = max(self::MAX_FILE_NAME_BYTES - strlen($suffix) - strlen($extensionPart), 1);

        $base = rtrim(mb_strcut($baseName, 0, $maxBaseBytes, 'UTF-8'), ' .');

        if ($base === '') {
            $base = self::FALLBACK_BASE_NAME;
        }

        return $base . $suffix . $extensionPart;
    }

    /**
     * @return array{0: string, 1: string} [base name, extension without dot]
     */
    private function splitOriginalName(string $originalName): array
    {
        $name = mb_convert_encoding($originalName, 'UTF-8', 'UTF-8');
        // Browsers send the plain file name, but never trust that.
        $name = (string)preg_replace('~^.*[\\\\/]~su', '', $name);

        $dot = strrpos($name, '.');

        if ($dot === false || $dot === 0) {
            return [$name, ''];
        }

        $extension = (string)preg_replace('/[^A-Za-z0-9_-]/', '', substr($name, $dot + 1));

        if (strlen($extension) > self::MAX_EXTENSION_LENGTH) {
            $extension = '';
        }

        return [substr($name, 0, $dot), $extension];
    }

    private function getTargetFolder(Folder $userFolder): Folder
    {
        if ($userFolder->nodeExists(self::TARGET_FOLDER)) {
            $node = $userFolder->get(self::TARGET_FOLDER);

            if ($node instanceof Folder) {
                return $node;
            }

            throw new NotPermittedException(self::TARGET_FOLDER . ' exists but is not a folder');
        }

        try {
            return $userFolder->newFolder(self::TARGET_FOLDER);
        } catch (\Exception $e) {
            // Created in parallel by another request?
            if ($userFolder->nodeExists(self::TARGET_FOLDER)) {
                $node = $userFolder->get(self::TARGET_FOLDER);

                if ($node instanceof Folder) {
                    return $node;
                }
            }

            throw $e;
        }
    }
}