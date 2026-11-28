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

use Psr\Http\Message\ServerRequestInterface;
use Tx\Cacheopt\CacheApi;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Frontend\Event\FilterMenuItemsEvent;

/**
 * TYPO3 core ignores the starttime/endtime of pages in menus (Forge #14277): a menu on a cached page keeps listing a
 * page after its endtime and does not show a page once its starttime has passed, until the page cache expires.
 *
 * This caps the page cache lifetime by the endtime of every listed page and, with enableStarttimeDiscovery, registers
 * the parent pages of menus that list subpages. The earliest upcoming starttime below those parents is looked up once
 * per page in UpcomingMenuPageLifetimeListener.
 */
final class MenuLifetimeCollector
{
    public function __construct(
        private readonly CacheApi $cacheApi,
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly MenuParentPageRegistry $menuParentPageRegistry,
    ) {}

    #[AsEventListener(identifier: 'cacheopt/menu-lifetime-collector')]
    public function __invoke(FilterMenuItemsEvent $event): void
    {
        // The event does not carry the request.
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$request instanceof ServerRequestInterface) {
            return;
        }

        foreach ($event->getFilteredMenuItems() as $page) {
            if (is_array($page)) {
                $this->cacheApi->registerRecordCacheLifetime('pages', $page, $request);
            }
        }

        $menuConfiguration = $event->getItemConfiguration();
        if (!$this->isStarttimeDiscoveryEnabled() || !$this->listsSubpages($menuConfiguration)) {
            return;
        }

        $this->menuParentPageRegistry->register(
            ...$this->getParentPageUids($event->getAllMenuItems(), $menuConfiguration)
        );
    }

    /**
     * The parents of the listed pages, plus the configured pages of a directory menu, which are the parents even when
     * none of their subpages is visible yet. A directory value from stdWrap is not resolved in the event and is only
     * known through its visible subpages.
     *
     * @return list<int>
     */
    private function getParentPageUids(array $allMenuItems, array $menuConfiguration): array
    {
        $pageUids = [];
        foreach ($allMenuItems as $page) {
            if (is_array($page) && isset($page['pid'])) {
                $pageUids[] = (int)$page['pid'];
            }
        }

        $directoryValue = $menuConfiguration['special.']['value'] ?? '';
        if (($menuConfiguration['special'] ?? '') === 'directory' && is_scalar($directoryValue)) {
            foreach (explode(',', (string)$directoryValue) as $pageUid) {
                if (is_numeric(trim($pageUid))) {
                    $pageUids[] = (int)$pageUid;
                }
            }
        }

        return $pageUids;
    }

    private function isStarttimeDiscoveryEnabled(): bool
    {
        return (bool)$this->extensionConfiguration->get('cacheopt', 'enableStarttimeDiscovery');
    }

    /**
     * Only a menu of subpages (the default menu and "directory") changes when a page below its parents starts. Other
     * special menus (list, rootline, …) list given pages, whose own starttime/endtime is registered above.
     */
    private function listsSubpages(array $menuConfiguration): bool
    {
        $special = $menuConfiguration['special'] ?? '';
        return $special === '' || $special === 'directory';
    }
}
