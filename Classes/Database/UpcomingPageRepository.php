<?php

declare(strict_types=1);

namespace Tx\Cacheopt\Database;

/*                                                                        *
 * This script belongs to the TYPO3 Extension "cacheopt".                 *
 *                                                                        *
 * It is free software; you can redistribute it and/or modify it under    *
 * the terms of the GNU General Public License, either version 3 of the   *
 * License, or (at your option) any later version.                        *
 *                                                                        *
 * The TYPO3 project - inspiring people to share!                         *
 *                                                                        */

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\HiddenRestriction;

/**
 * @internal
 */
final class UpcomingPageRepository
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * The earliest starttime after $now of the pages below the given parents, or null if there is none.
     *
     * @param list<int> $parentPageUids
     */
    public function findFirstStarttimeBelow(array $parentPageUids, int $now): ?int
    {
        $starttimeColumn = $GLOBALS['TCA']['pages']['ctrl']['enablecolumns']['starttime'] ?? null;
        if ($parentPageUids === [] || !is_string($starttimeColumn) || $starttimeColumn === '') {
            return null;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
            ->add(new HiddenRestriction());
        $starttime = $queryBuilder
            ->selectLiteral('MIN(' . $queryBuilder->quoteIdentifier($starttimeColumn) . ')')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->in(
                    'pid',
                    $queryBuilder->createNamedParameter($parentPageUids, ArrayParameterType::INTEGER)
                ),
                $queryBuilder->expr()->gt(
                    $starttimeColumn,
                    $queryBuilder->createNamedParameter($now, Connection::PARAM_INT)
                )
            )
            ->executeQuery()
            ->fetchOne();

        return $starttime === null || $starttime === false ? null : (int)$starttime;
    }
}
