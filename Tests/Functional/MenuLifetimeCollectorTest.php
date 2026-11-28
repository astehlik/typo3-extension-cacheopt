<?php

declare(strict_types=1);

namespace Tx\Cacheopt\Tests\Functional;

/*                                                                        *
 * This script belongs to the TYPO3 Extension "cacheopt".                 *
 *                                                                        *
 * It is free software; you can redistribute it and/or modify it under    *
 * the terms of the GNU General Public License, either version 3 of the   *
 * License, or (at your option) any later version.                        *
 *                                                                        *
 * The TYPO3 project - inspiring people to share!                         *
 *                                                                        */

/**
 * PAGE_UID_CONTAINING_MENU renders a "menu_subpages" content element listing the subpages of PAGE_UID_MENU_PARENT.
 */
class MenuLifetimeCollectorTest extends CacheOptimizerTestAbstract
{
    public const PAGE_UID_CONTAINING_MENU = 150;

    public const PAGE_UID_MENU_CHILD_UPCOMING = 153;

    public const PAGE_UID_MENU_CHILD_VISIBLE = 152;

    public function testEndtimeOfListedSubpageCapsPageCacheLifetime(): void
    {
        $futureEndtime = $GLOBALS['EXEC_TIME'] + 3600;
        $this->getActionService()->modifyRecord(
            'pages',
            self::PAGE_UID_MENU_CHILD_VISIBLE,
            ['endtime' => $futureEndtime]
        );

        $this->fillPageCache(self::PAGE_UID_CONTAINING_MENU);

        $this->assertPageCacheExpiresAround(self::PAGE_UID_CONTAINING_MENU, $futureEndtime);
    }

    public function testPageCacheKeepsDefaultLifetimeWithoutTimedSubpages(): void
    {
        $this->fillPageCache(self::PAGE_UID_CONTAINING_MENU);

        self::assertGreaterThan(
            $GLOBALS['EXEC_TIME'] + 23 * 3600,
            $this->getPageCacheExpires(self::PAGE_UID_CONTAINING_MENU)
        );
    }

    /**
     * The upcoming subpage is not part of the rendered menu at all, so its starttime can only be found below the
     * parent of the menu.
     */
    public function testStarttimeOfUpcomingSubpageCapsPageCacheLifetime(): void
    {
        $futureStarttime = $GLOBALS['EXEC_TIME'] + 3600;
        $this->getActionService()->modifyRecord(
            'pages',
            self::PAGE_UID_MENU_CHILD_UPCOMING,
            ['starttime' => $futureStarttime]
        );

        $this->fillPageCache(self::PAGE_UID_CONTAINING_MENU);

        $this->assertPageCacheExpiresAround(self::PAGE_UID_CONTAINING_MENU, $futureStarttime);
    }

    /**
     * Clearly before the default 24h cache period, with some slack for the time that passes between computing the
     * timestamp and rendering the page.
     */
    private function assertPageCacheExpiresAround(int $pageUid, int $timestamp): void
    {
        $expires = $this->getPageCacheExpires($pageUid);

        self::assertGreaterThan($GLOBALS['EXEC_TIME'] + 1800, $expires);
        self::assertLessThanOrEqual($timestamp + 300, $expires);
    }
}
