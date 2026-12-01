<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\Db\TransactionDocument;
use OCA\SfxonItam\Validator\TransactionDocumentValidator;
use OCP\AppFramework\Db\Entity;

class TransactionDocumentService extends ItamServiceAbstract
{
    public function __construct(
        private readonly TransactionDocumentValidator $transactionDocumentValidator,)
    {
    }

    public function createNewEntity(): Entity
    {
        return new TransactionDocument();
    }

    public function getDataFromRequest($requestArray, $expectedFields)
    {
        return array_intersect_key(
            $requestArray,
            array_flip($expectedFields)
        );
    }

    public function validateData(array $data, ?int $excludeId = null)
    {
        return $this->transactionDocumentValidator->validate($data, $excludeId);
    }
}