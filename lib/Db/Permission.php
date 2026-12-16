<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\Entity;

/**
 * Rights of one principal (a single user or a group) for one module.
 *
 * @method string getPrincipalType()
 * @method void setPrincipalType(string $principalType)
 * @method string getPrincipalId()
 * @method void setPrincipalId(string $principalId)
 * @method string getModule()
 * @method void setModule(string $module)
 * @method bool getCanRead()
 * @method void setCanRead(bool $canRead)
 * @method bool getCanWrite()
 * @method void setCanWrite(bool $canWrite)
 * @method bool getCanDelete()
 * @method void setCanDelete(bool $canDelete)
 */
class Permission extends Entity implements \JsonSerializable
{
    public const TYPE_USER = 'user';
    public const TYPE_GROUP = 'group';
    public const TYPES = [self::TYPE_USER, self::TYPE_GROUP];

    protected ?string $principalType = null;
    protected ?string $principalId = null;
    protected ?string $module = null;
    protected bool $canRead = false;
    protected bool $canWrite = false;
    protected bool $canDelete = false;

    public function __construct()
    {
        $this->addType('id', 'integer');
        $this->addType('canRead', 'boolean');
        $this->addType('canWrite', 'boolean');
        $this->addType('canDelete', 'boolean');
    }

    public function jsonSerialize(): array
    {
        return [
            'principalType' => $this->principalType,
            'principalId' => $this->principalId,
            'module' => $this->module,
            'canRead' => $this->canRead,
            'canWrite' => $this->canWrite,
            'canDelete' => $this->canDelete,
        ];
    }
}
