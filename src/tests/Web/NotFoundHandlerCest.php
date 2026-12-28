<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Support\WebTester;

final class NotFoundHandlerCest
{
    private const MISSING_PATH = '/non-existent-page';
    private const EXPECTED_NOT_FOUND = 404;
    private const HEADING_SELECTOR = 'h1';

    public function nonExistentPage(WebTester $I): void
    {
        $expectedHeading = 'Página não encontrada';
        $I->amOnPage(self::MISSING_PATH);
        $I->canSeeResponseCodeIs(self::EXPECTED_NOT_FOUND);
        $I->see(
            $expectedHeading,
            self::HEADING_SELECTOR,
        );
    }

    public function returnHome(WebTester $I): void
    {
        $homeLink = 'Voltar ao início';
        $expectedBrand = 'Guesant';
        $I->amOnPage(self::MISSING_PATH);
        $I->canSeeResponseCodeIs(self::EXPECTED_NOT_FOUND);
        $I->click($homeLink);
        $I->see(
            $expectedBrand,
            self::HEADING_SELECTOR,
        );
    }
}
