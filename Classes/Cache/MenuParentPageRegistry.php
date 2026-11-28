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

use TYPO3\CMS\Core\SingletonInterface;

/**
 * Parent pages of the menus rendered for the current page, collected by MenuLifetimeCollector and consumed once by
 * UpcomingMenuPageLifetimeListener.
 */
class MenuParentPageRegistry implements SingletonInterface
{
    /**
     * @var array<int, true>
     */
    private array $pageUids = [];

    public function register(int ...$pageUids): void
    {
        foreach ($pageUids as $pageUid) {
            if ($pageUid > 0) {
                $this->pageUids[$pageUid] = true;
            }
        }
    }

    /**
     * Returns the collected page uids and starts over, so the next page rendered in the same process does not
     * inherit them.
     *
     * @return list<int>
     */
    public function takeAll(): array
    {
        $pageUids = array_keys($this->pageUids);
        $this->pageUids = [];
        return $pageUids;
    }
}
