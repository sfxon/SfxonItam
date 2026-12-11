<?php declare(strict_types=1);

namespace OCA\SfxonItam\Definition;

use OCA\SfxonItam\Db\DeviceTypeMapper;
use OCA\SfxonItam\Db\NumberRange;
use OCA\SfxonItam\Db\NumberRangeMapper;
use OCA\SfxonItam\Service\NumberRangeService;
use OCP\IL10N;

final class NumberRangeDefinition extends EntityDefinition
{
    public const KEY = 'numberRange';

    public function __construct()
    {
        parent::__construct(
            key: self::KEY,
            label: 'Number Range',
            route: 'number-range',
            entityClass: NumberRange::class,
            mapperClass: NumberRangeMapper::class,
            serviceClass: NumberRangeService::class,
            customFieldGroup: 'sfxon_number_range',
            listIncludes: [],
            expectedFields: ['name', 'prefix', 'digits', 'startValue'],
            deleteGuards: [
                new DeleteGuard(
                    DeviceTypeMapper::class,
                    'number_range_id',
                    static fn (IL10N $l): string => $l->t('Cannot delete. There are still device types assigned to this number range.')
                ),
            ],
        );
    }
}
