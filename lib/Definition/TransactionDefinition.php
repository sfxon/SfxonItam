<?php declare(strict_types=1);

namespace OCA\SfxonItam\Definition;

use OCA\SfxonItam\Db\Transaction;
use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Service\TransactionService;

final class TransactionDefinition extends EntityDefinition
{
    public const KEY = 'transaction';

    public function __construct()
    {
        parent::__construct(
            key: self::KEY,
            label: 'Purchase Transaction',
            route: 'transaction',
            entityClass: Transaction::class,
            mapperClass: TransactionMapper::class,
            serviceClass: TransactionService::class,
            customFieldGroup: 'sfxon_transaction',
            defaultOrderBy: 'transactionDate',
            expectedFields: [
                'purchaseId',
                'transactionTypeId',
                'transactionDate',
                'sortOrder',
                'comment',
            ],
            listIncludes: [
                'transactionType' => [],
                'purchase' => ['fields' => ['id', 'name', 'purchase_date', 'merchant_id']],
            ],
        );
    }
}