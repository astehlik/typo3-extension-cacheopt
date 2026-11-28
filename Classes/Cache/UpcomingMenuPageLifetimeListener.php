<?php

declare(strict_types=1);

namespace Tx\Cacheopt\Cache;

/*                                                                        *
 * This script belongs to the TYPO3 Extension "cacheopt".                 *
 *                                                                        *
 * It is free software; you can redistribute it and/or modify it under    *
 * the terms of the GNU General Public License, either version 3 of the   *
 * License, or (at your option) any later version.                        *
 */

use Tx\Cacheopt\Database\UpcomingPageRepository;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Cache\CacheDataCollector;
use TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent;

/**
 * Caps the page cache lifetime by the earliest future starttime of a page below the parents collected by
 * MenuLifetimeCollector: one query per generated page instead of one per menu. Runs after the content is generated
 * and before the page cache lifetime is resolved.
 */
final class UpcomingMenuPageLifetimeListener
{
    public function __construct(
        private readonly MenuParentPageRegistry $menuParentPageRegistry,
        private readonly UpcomingPageRepository $upcomingPageRepository,
    ) {}

    #[AsEventListener(identifier: 'cacheopt/upcoming-menu-page-lifetime-listener')]
    public function __invoke(AfterCacheableContentIsGeneratedEvent $event): void
    {
        $parentPageUids = $this->menuParentPageRegistry->takeAll();
        $cacheCollector = $event->getRequest()->getAttribute('frontend.cache.collector');
        if (!$event->isCachingEnabled() || !$cacheCollector instanceof CacheDataCollector) {
            return;
        }

        $starttime = $this->upcomingPageRepository->findFirstStarttimeBelow(
            $parentPageUids,
            (int)$GLOBALS['EXEC_TIME']
        );
        if ($starttime !== null) {
            // The page cache expires at EXEC_TIME + lifetime; +1 second so it is regenerated after the starttime.
            $cacheCollector->restrictMaximumLifetime($starttime - (int)$GLOBALS['EXEC_TIME'] + 1);
        }
    }
}
