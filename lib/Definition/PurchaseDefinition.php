<?php declare(strict_types=1);

namespace OCA\SfxonItam\Definition;

use OCA\SfxonItam\Db\DeviceMapper;
use OCA\SfxonItam\Db\Purchase;
use OCA\SfxonItam\Db\PurchaseMapper;
use OCA\SfxonItam\Service\PurchaseService;
use OCP\IL10N;

final class PurchaseDefinition extends EntityDefinition
{
    public const KEY = 'purchase';

    public function __construct()
    {
        parent::__construct(
            key: self::KEY,
            label: 'Purchase',
            route: 'purchase',
            entityClass: Purchase::class,
            mapperClass: PurchaseMapper::class,
            serviceClass: PurchaseService::class,
            customFieldGroup: 'sfxon_purchase',
            defaultOrderBy: 'purchaseDate',
            expectedFields: [
                'name',
                'purchaseDate',
                'lastDayOfGuarantee',
                'merchantId',
            ],
            listIncludes: [
                'merchant' => [],
            ],
            deleteGuards: [
                new DeleteGuard(
                    DeviceMapper::class,
                    'purchase_id',
                    static fn (IL10N $l): string => $l->t('This purchase is still assigned to at least one device and cannot be deleted.')
                ),
            ],
        );
    }
}