<?php

declare(strict_types=1);

namespace App\Tests\Console;

use App\Tests\Support\ConsoleTester;

final class YiiCest
{
    public function base(ConsoleTester $I): void
    {
        $successExitCode = 0;
        $consoleBanner = 'Yii Console';
        $I->runApp();
        $I->canSeeResultCodeIs($successExitCode);
        $I->seeInShellOutput($consoleBanner);
    }
}
