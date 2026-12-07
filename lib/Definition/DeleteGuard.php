<?php declare(strict_types=1);

namespace OCA\SfxonItam\Definition;

use OCP\IL10N;

/**
 * Prevents the deletion of an entity as long as it is referenced in another table.
 */
final class DeleteGuard
{
    /**
     * @param class-string $mapperClass Mapper of the referenced Entity (needs isEntityValueInUse())
     * @param string $column Foreign Key-Column in the referenced table.
     * @param \Closure(IL10N): string $message Error message for the user. It is a closure, so that the text can be
     *        written as `$l->t('...')` with a string literal, which the translationtool finds.
     */
    public function __construct(
        public readonly string $mapperClass,
        public readonly string $column,
        public readonly \Closure $message,
    ) {
    }
}