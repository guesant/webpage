<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Blog\PostSearch;
use Codeception\Test\Unit;

use function PHPUnit\Framework\assertSame;

final class PostSearchTest extends Unit
{
    public function testPaginationUsesOnlyPositivePageNumbersOfAtMostSixDigits(): void
    {
        $pages = [
            [
                null,
                1,
                0,
            ],
            [
                [],
                1,
                0,
            ],
            [
                '0',
                1,
                0,
            ],
            [
                '01',
                1,
                0,
            ],
            [
                '-1',
                1,
                0,
            ],
            [
                '1.5',
                1,
                0,
            ],
            [
                '2',
                2,
                3,
            ],
            [
                '999999',
                999999,
                2999994,
            ],
            [
                '1000000',
                1,
                0,
            ],
        ];
        $pageParameter = 'pagina';

        foreach ($pages as [$input, $expectedPage, $expectedOffset]) {
            $search = PostSearch::fromQuery([$pageParameter => $input]);
            assertSame(
                $expectedPage,
                $search->page,
            );
            assertSame(
                $expectedOffset,
                $search->offset(),
            );
        }
    }

    public function testPreservesThePublicFilterContractAndRejectsInvalidMonths(): void
    {
        $localizedQuery = [
            'q' => ' código ',
            'categoria' => ' Tecnologia ',
            'mes' => ' 2026-12 ',
        ];
        $malformedQuery = [
            'q' => [],
            'categoria' => null,
            'mes' => '2026-13',
        ];

        assertSame(
            [
                'q' => 'código',
                'categoria' => 'Tecnologia',
                'mes' => '2026-12',
            ],
            PostSearch::fromQuery($localizedQuery)->filters(),
        );
        assertSame(
            [
                'q' => '',
                'categoria' => '',
                'mes' => '',
            ],
            PostSearch::fromQuery($malformedQuery)->filters(),
        );
    }

    public function testLimitsUseCharactersInsteadOfUtf8Bytes(): void
    {
        $accentedLetter = 'á';
        $overlongLength = 161;
        $overlong = str_repeat(
            $accentedLetter,
            $overlongLength,
        );
        $params = [
            'q' => $overlong,
            'categoria' => $overlong,
        ];
        $search = PostSearch::fromQuery($params);

        assertSame(
            160,
            mb_strlen($search->term),
        );
        assertSame(
            80,
            mb_strlen($search->category),
        );
    }
}
