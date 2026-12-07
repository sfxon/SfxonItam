<?php declare(strict_types=1);

namespace OCA\SfxonItam\Definition;

use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Db\TransactionType;
use OCA\SfxonItam\Db\TransactionTypeMapper;
use OCA\SfxonItam\Service\TransactionTypeService;
use OCP\IL10N;

final class TransactionTypeDefinition extends EntityDefinition
{
    public const KEY = 'transactionType';

    public function __construct()
    {
        parent::__construct(
            key: self::KEY,
            label: 'Purchase Transaction Type',
            route: 'transactionType',
            entityClass: TransactionType::class,
            mapperClass: TransactionTypeMapper::class,
            serviceClass: TransactionTypeService::class,
            customFieldGroup: 'sfxon_transaction_type',
            defaultOrderBy: 'sortOrder',
            expectedFields: [
                'name',
                'comment',
                'sortOrder',
            ],
            deleteGuards: [
                new DeleteGuard(
                    TransactionMapper::class,
                    'transaction_type_id',
                    static fn (IL10N $l): string => $l->t('This transaction type is still used by transactions and cannot be deleted.')
                ),
            ],
        );
    }
}