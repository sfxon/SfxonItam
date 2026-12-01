<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Service\FileMetaService;
use OCP\IL10N;
use OCP\IUserSession;

class TransactionDocumentValidator {
    use TValidatesFields;

    private const TEXT_MAX_LENGTH = 300;

    public function __construct(
        private IL10N $l,
        private TransactionMapper $transactionMapper,
        private FileMetaService $fileMetaService,
        private IUserSession $userSession,
    ) {
    }

    /**
     * @return array{valid: bool, errors: array<string, string>}
     */
    public function validate(array $data, ?int $excludeId = null): array {
        $errors = [];

        $this->checkReference(
            $errors,
            'transactionId',
            $data['transactionId'] ?? null,
            $this->transactionMapper,
            $this->l->t('The selected transaction does not exist.'),
            true
        );

        if ($this->isBlank($data['name'] ?? null)) {
            $errors['name'] = $this->l->t('The field "%s" is required.', ['name']);
        } else {
            $this->checkOptionalString($errors, 'name', $data['name'], self::TEXT_MAX_LENGTH);
        }

        // Documents are often dated in the past or issued later, so future dates are not rejected here.
        $this->checkOptionalDate($errors, 'documentDate', $data['documentDate'] ?? null);
        $this->checkOptionalString($errors, 'documentNumberExternal', $data['documentNumberExternal'] ?? null, self::TEXT_MAX_LENGTH);
        $this->checkOptionalString($errors, 'documentNumberInternal', $data['documentNumberInternal'] ?? null, self::TEXT_MAX_LENGTH);
        $this->checkFile($errors, $data['documentId'] ?? null);

        return [
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, string> $errors
     */
    private function checkFile(array &$errors, mixed $value): void {
        if ($this->isBlankReference($value)) {
            return;
        }

        $fileId = $this->toPositiveInt($value);

        if ($fileId === null) {
            $errors['documentId'] = $this->l->t('The field "%s" must be a valid ID.', ['documentId']);

            return;
        }

        if (!$this->isReadableFile($fileId)) {
            $errors['documentId'] = $this->l->t('The selected file does not exist or is not accessible.');
        }
    }

    private function isReadableFile(int $fileId): bool {
        $user = $this->userSession->getUser();

        return $user !== null && $this->fileMetaService->isReadableFile($user->getUID(), $fileId);
    }
}