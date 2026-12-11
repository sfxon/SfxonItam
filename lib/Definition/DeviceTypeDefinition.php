<?php declare(strict_types=1);

namespace OCA\SfxonItam\Definition;

use OCA\SfxonItam\Db\DeviceMapper;
use OCA\SfxonItam\Db\DeviceType;
use OCA\SfxonItam\Db\DeviceTypeMapper;
use OCA\SfxonItam\Service\DeviceTypeService;
use OCP\IL10N;

final class DeviceTypeDefinition extends EntityDefinition
{
    public const KEY = 'deviceType';

    public function __construct()
    {
        parent::__construct(
            key: self::KEY,
            label: 'Device Type',
            route: 'device-type',
            entityClass: DeviceType::class,
            mapperClass: DeviceTypeMapper::class,
            serviceClass: DeviceTypeService::class,
            customFieldGroup: 'sfxon_device_type',
            listIncludes: [
                'manufacturer' => [],
                // Needed by the editor (preselects the number range) and for the label "name – prefix".
                'numberRange' => ['fields' => ['id', 'name', 'prefix']],
            ],
            expectedFields: ['name', 'manufacturerId', 'numberRangeId', 'comment', 'imageFileId', 'iconKey'],
            deleteGuards: [
                new DeleteGuard(
                    DeviceMapper::class,
                    'device_type_id',
                    static fn (IL10N $l): string => $l->t('Cannot delete. There are still devices assigned to this device type.')
                ),
            ],
        );
    }
}