<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Service\AccessState;
use OCP\AppFramework\Services\IInitialState;

/**
 * For controllers that render a page: every page gets the rights of the current user with the response
 * (loadState('sfxonitam', 'permissions') in the frontend). No further request is needed.
 */
trait ProvidesAccessState
{
    /**
     * @param array<string, mixed>|null $entity entity specific information of the page (see AccessState::build())
     */
    protected function provideAccessState(IInitialState $initialState, ?array $entity = null): void
    {
        $initialState->provideInitialState('permissions', \OCP\Server::get(AccessState::class)->build($entity));
    }
}
