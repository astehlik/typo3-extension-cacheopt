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
 * With enableStarttimeDiscovery switched off, only the endtime of the listed pages caps the page cache lifetime.
 */
class MenuLifetimeCollectorStarttimeDiscoveryDisabledTest extends CacheOptimizerTestAbstract
{
    protected function setUp(): void
    {
        $this->configurationToUseInTestInstance['EXTENSIONS']['cacheopt']['enableStarttimeDiscovery'] = 0;
        parent::setUp();
    }

    public function testEndtimeOfListedSubpageStillCapsPageCacheLifetime(): void
    {
        $futureEndtime = $GLOBALS['EXEC_TIME'] + 3600;
        $this->getActionService()->modifyRecord(
            'pages',
            MenuLifetimeCollectorTest::PAGE_UID_MENU_CHILD_VISIBLE,
            ['endtime' => $futureEndtime]
        );

        $this->fillPageCache(MenuLifetimeCollectorTest::PAGE_UID_CONTAINING_MENU);

        $expires = $this->getPageCacheExpires(MenuLifetimeCollectorTest::PAGE_UID_CONTAINING_MENU);
        self::assertGreaterThan($GLOBALS['EXEC_TIME'] + 1800, $expires);
        self::assertLessThanOrEqual($futureEndtime + 300, $expires);
    }

    public function testStarttimeOfUpcomingSubpageKeepsDefaultLifetime(): void
    {
        $this->getActionService()->modifyRecord(
            'pages',
            MenuLifetimeCollectorTest::PAGE_UID_MENU_CHILD_UPCOMING,
            ['starttime' => $GLOBALS['EXEC_TIME'] + 3600]
        );

        $this->fillPageCache(MenuLifetimeCollectorTest::PAGE_UID_CONTAINING_MENU);

        self::assertGreaterThan(
            $GLOBALS['EXEC_TIME'] + 23 * 3600,
            $this->getPageCacheExpires(MenuLifetimeCollectorTest::PAGE_UID_CONTAINING_MENU)
        );
    }
}
