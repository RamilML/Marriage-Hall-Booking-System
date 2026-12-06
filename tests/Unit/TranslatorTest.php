<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Translator;
use Tests\TestCase;

final class TranslatorTest extends TestCase
{
    public function testRuAndKgDictionariesHaveIdenticalKeys(): void
    {
        $ru = require $this->basePath . '/lang/ru.php';
        $kg = require $this->basePath . '/lang/kg.php';

        $ruKeys = array_keys($ru);
        $kgKeys = array_keys($kg);
        sort($ruKeys);
        sort($kgKeys);

        $this->assertSame($ruKeys, $kgKeys, 'RU and KG dictionaries must have identical keys');
    }

    public function testTranslatorAndHttpLanguageSwitch(): void
    {
        $tr = new Translator($this->basePath . '/lang', 'ru');
        $this->assertSame('Найдите идеальный зал для вашего торжества', $tr->t('hero.title'));

        $tr->setLocale('kg');
        $this->assertSame('Майрамыңызга ылайыктуу залды табыңыз', $tr->t('hero.title'));

        // Path traversal / invalid locale ignored
        $tr->setLocale('../../etc/passwd');
        $this->assertSame('kg', $tr->locale());

        $venue = ['name_ru' => 'Хан-Тенгри Резиденс', 'name_kg' => 'Хан-Теңири Резиденс'];
        $this->assertSame('Хан-Теңири Резиденс', $tr->localized($venue, 'name'));

        // HTTP switch via ?lang=kg persists in session
        $this->seedBasicUsers();
        $app = $this->createApp();
        $kgResp = $this->httpGet($app, '/client/reviews.php', ['lang' => 'kg']);
        $this->assertSame(200, $kgResp->status());
        $this->assertContainsString('Ресторандардын пикирлери жана рейтингдери', $kgResp->body());

        $nextResp = $this->httpGet($app, '/auth/login.php');
        $this->assertContainsString('Системага кирүү', $nextResp->body());
    }
}
