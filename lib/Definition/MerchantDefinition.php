<?php declare(strict_types=1);

namespace OCA\SfxonItam\Definition;

use OCA\SfxonItam\Db\Merchant;
use OCA\SfxonItam\Db\MerchantMapper;
use OCA\SfxonItam\Db\PurchaseMapper;
use OCA\SfxonItam\Service\MerchantService;
use OCP\IL10N;

final class MerchantDefinition extends EntityDefinition
{
    public const KEY = 'merchant';

    public function __construct()
    {
        parent::__construct(
            key: self::KEY,
            label: 'Merchant',
            route: 'merchant',
            entityClass: Merchant::class,
            mapperClass: MerchantMapper::class,
            serviceClass: MerchantService::class,
            customFieldGroup: 'sfxon_merchant',
            expectedFields: ['name', 'comment'],
            deleteGuards: [
                new DeleteGuard(
                    PurchaseMapper::class,
                    'merchant_id',
                    static fn (IL10N $l): string => $l->t('This merchant is referenced by purchases and cannot be deleted.')
                ),
            ],
        );
    }
}