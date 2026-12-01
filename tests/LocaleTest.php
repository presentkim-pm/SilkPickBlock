<?php

declare(strict_types=1);

namespace kim\present\silkpickblock\tests;

use PHPUnit\Framework\TestCase;

final class LocaleTest extends TestCase{

    public function testEveryLocaleDefinesTheSameKeys() : void{
        $eng = parse_ini_file(dirname(__DIR__) . '/resources/locale/eng.ini', false, INI_SCANNER_RAW);
        $kor = parse_ini_file(dirname(__DIR__) . '/resources/locale/kor.ini', false, INI_SCANNER_RAW);
        self::assertIsArray($eng);
        self::assertIsArray($kor);
        self::assertSame(array_keys($eng), array_keys($kor));
        self::assertArrayHasKey('silkpickblock.copied', $eng);
    }
}
