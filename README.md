# Payment Accounts — Silverstripe Module

A Silverstripe module for managing payment accounts. It supports multiple account types:

- **Bank accounts** — IBAN, BIC, bank name
- **Credit cards** — card type, last 4 digits, expiry date
- **Online accounts** — provider (PayPal, Stripe, Klarna, Apple Pay, Google Pay), account e-mail

## Installation

Requires PHP 8.3 or newer (within PHP 8) and Silverstripe 6.

```bash
composer require clesson-de/silverstripe-payment-accounts
```

The account models can be used on their own. To attach accounts to Contacts and
manage them from a Contact's CMS interface, also install
`clesson-de/silverstripe-contacts`; that module provides the Contact relation,
ownership extension and GridField integration:

```bash
composer require clesson-de/silverstripe-contacts
```

Then run:

```
/dev/build?flush=all
```

### Runtime dependencies

Composer installs the Silverstripe framework and
`symbiote/silverstripe-gridfieldextensions`, which provides the multi-class
GridField add action used by this module. The Contacts integration is separate
to avoid a circular dependency: install `clesson-de/silverstripe-contacts` in
the application to add Contact relations and the Contact CMS interface.

## Sensitive payment data

Bank account IBANs and online-account e-mail addresses are stored as account
details and should be treated as sensitive personal data. Access is restricted
to CMS users by the model permissions; configure CMS access carefully and
protect database backups and other copies of the data. This module does not
store complete credit-card numbers or card security codes: credit-card records
contain only the card type, last four digits and expiry date. It does not
process payments.

## Developer Documentation

### Data Model

```
PaymentAccount          (Holder, Alias, Note)
 ├── BankAccount         (+ BIC, IBAN, Name)
 ├── CreditCard          (+ CardType, Last4Digits, ExpiryDate)
 └── OnlineAccount       (+ Provider, AccountEmail)
```

Each subclass stores its base fields in the `PaymentAccount` table and its
type-specific fields in a separate table. Silverstripe's ORM handles the JOIN
automatically.

Every account type has an optional `Alias` (`Varchar(100)`) for a personal name
or identifier, editable in the CMS. `BankAccount::getSummary()` returns only the
alias when set, otherwise the bank name and IBAN as before. Other account types
retain their existing summaries. Run `/dev/build?flush=all` after upgrading to
add the shared field.

### Constants

| Class | Purpose |
|---|---|
| `Clesson\Silverstripe\PaymentAccount\Constants\CreditCardType` | Card type options (visa, mastercard, amex, diners, other) |
| `Clesson\Silverstripe\PaymentAccount\Constants\OnlineAccountProvider` | Provider options (paypal, stripe, klarna, apple_pay, google_pay, other) |

Use `CreditCardType::options()` or `OnlineAccountProvider::options()` to get a translated dropdown array. Use `::label($value)` to get the translated label for a stored value.

### Extension Points

The GridField config can be extended via the `updateConfig` hook:

```php
// In your extension
public function updateConfig(GridFieldConfig $config): void
{
    // add or remove components
}
```

Apply the extension to `Clesson\Silverstripe\PaymentAccount\Forms\GridFieldConfig_PaymentAccountsInContact` in the host application's `_config/extensions.yml`.

### Database Tables

| Table | Contents |
|---|---|
| `BankAccount_PaymentAccount` | Base fields (Holder, Alias, Note, ClassName) + ContactID (via contacts extension) |
| `BankAccount_BankAccount` | Bank-specific fields (Name, BIC, IBAN) |
| `BankAccount_CreditCard` | Card-specific fields (CardType, Last4Digits, ExpiryDate) |
| `BankAccount_OnlineAccount` | Online account fields (Provider, AccountEmail) |

> Table names are prefixed with `BankAccount_` for historical reasons and will not change to avoid data migration.
