<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\PaymentAccount\Tests\Helpers;

use Clesson\Silverstripe\PaymentAccount\Helpers\IbanHelper;
use PHPUnit\Framework\TestCase;

/**
 * Covers structural IBAN checks and checksum validation.
 *
 * @package Clesson\Silverstripe\PaymentAccount
 * @subpackage Tests
 */
class IbanHelperTest extends TestCase
{
    /** Accepts a valid IBAN with or without display whitespace. */
    public function testAcceptsValidIban(): void
    {
        self::assertTrue(IbanHelper::isValid('DE89370400440532013000'));
        self::assertTrue(IbanHelper::isValid('DE89 3704 0044 0532 0130 00'));
    }

    /** Rejects malformed characters, invalid checksums and out-of-range lengths. */
    public function testRejectsInvalidIban(): void
    {
        self::assertFalse(IbanHelper::isValid('DE00370400440532013000'));
        self::assertFalse(IbanHelper::isValid('DE89-3704-0044-0532-0130-00'));
        self::assertFalse(IbanHelper::isValid('DE1234567890123'));
        self::assertFalse(IbanHelper::isValid('DE89' . str_repeat('1', 31)));
    }
}
