<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Support\WebTester;

final class HomePageCest
{
    public function base(WebTester $I): void
    {
        $homePath = '/';
        $headingSelector = 'h1';
        $expectedBrand = 'Guesant';
        $blogLink = 'Blog';
        $expectedBlogPath = '/en-US/posts/';

        $I->amOnPage($homePath);
        $I->see(
            $expectedBrand,
            $headingSelector,
        );
        $I->seeLink(
            $blogLink,
            $expectedBlogPath,
        );
    }
}
