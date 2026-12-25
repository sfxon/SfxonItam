<?php declare(strict_types=1);

namespace OCA\SfxonItam\Exception;

class PermissionDeniedException extends \Exception
{
    /** @param string $reason Why access was denied. Only for the log, never shown to the user. */
    public function __construct(private readonly string $reason = '')
    {
        parent::__construct($reason);
    }

    public function getReason(): string
    {
        return $this->reason;
    }
}