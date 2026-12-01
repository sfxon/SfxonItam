<?php declare(strict_types=1);

namespace OCA\SfxonItam\Definition;

use OCA\SfxonItam\Db\TransactionDocument;
use OCA\SfxonItam\Db\TransactionDocumentMapper;
use OCA\SfxonItam\Service\TransactionDocumentService;

final class TransactionDocumentDefinition extends EntityDefinition
{
    public const KEY = 'transactionDocument';

    public function __construct()
    {
        parent::__construct(
            key: self::KEY,
            label: 'Purchase Transaction Document',
            route: 'transactionDocument',
            entityClass: TransactionDocument::class,
            mapperClass: TransactionDocumentMapper::class,
            serviceClass: TransactionDocumentService::class,
            customFieldGroup: 'sfxon_transaction_document',
            defaultOrderBy: 'name',
            expectedFields: [
                'transactionId',
                'documentId',
                'name',
                'documentDate',
                'documentNumberExternal',
                'documentNumberInternal',
            ],
        );
    }
}