<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\PaymentAccount\Tests\Models;

use Clesson\Silverstripe\PaymentAccount\Models\BankAccount;
use Clesson\Silverstripe\PaymentAccount\Models\CreditCard;
use Clesson\Silverstripe\PaymentAccount\Models\OnlineAccount;
use Clesson\Silverstripe\PaymentAccount\Models\PaymentAccount;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\TextField;

/**
 * Covers the shared alias and account-specific summary behavior.
 *
 * @package Clesson\Silverstripe\PaymentAccount
 * @subpackage Tests
 */
class PaymentAccountTest extends SapphireTest
{
    protected $usesDatabase = true;

    /** Every account type exposes and persists the optional alias independently. */
    public function testAliasForEveryAccountType(): void
    {
        $accounts = [
            PaymentAccount::create(['Holder' => 'Owner']),
            BankAccount::create([
                'Holder' => 'Owner', 'Name' => 'Bank', 'BIC' => 'COBADEFFXXX', 'IBAN' => 'DE89370400440532013000',
            ]),
            CreditCard::create(['Holder' => 'Owner', 'CardType' => 'visa', 'Last4Digits' => '1234']),
            OnlineAccount::create(['Holder' => 'Owner', 'Provider' => 'paypal']),
        ];
        foreach ($accounts as $account) {
            $this->assertTrue($account->validate()->isValid());
            $account->write();
            $summary = $account->getSummary();
            $field = $account->getCMSFields()->dataFieldByName('Alias');
            $this->assertInstanceOf(TextField::class, $field);
            $this->assertSame(100, $field->getMaxLength());
            $field->setSubmittedValue('Personal account');
            $field->saveInto($account);
            $account->write();
            $saved = PaymentAccount::get()->byID($account->ID);
            $this->assertSame('Personal account', $saved->Alias);
            $this->assertSame($saved instanceof BankAccount ? 'Personal account' : $summary, $saved->getSummary());
        }
    }

    /** Falls back to the original bank summary when the alias is absent or cleared. */
    public function testBankSummaryFallback(): void
    {
        $account = BankAccount::create(['Name' => 'Bank', 'IBAN' => 'DE89 3704 0044 0532 0130 00']);
        $expected = 'Bank — DE89 3704 0044 0532 0130 00';
        $this->assertSame($expected, $account->getSummary());
        $account->Alias = 'Household account';
        $this->assertSame('Household account', $account->getSummary());
        $account->Alias = '';
        $this->assertSame($expected, $account->getSummary());
    }

    /** Rejects card types outside the documented options. */
    public function testCreditCardRejectsUnsupportedType(): void
    {
        $account = CreditCard::create(['Holder' => 'Owner', 'CardType' => 'unsupported']);

        $this->assertFalse($account->validate()->isValid());
    }

    /** Rejects online providers outside the documented options. */
    public function testOnlineAccountRejectsUnsupportedProvider(): void
    {
        $account = OnlineAccount::create(['Holder' => 'Owner', 'Provider' => 'unsupported']);

        $this->assertFalse($account->validate()->isValid());
    }
}
