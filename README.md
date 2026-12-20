# VerifySpeed PHP SDK

Official PHP SDK for VerifySpeed API.

## Requirements

- PHP 8.1 or higher
- Composer

## Installation

You can install the package via composer: 


```bash
composer require verifyspeed/vs-php
```

## Usage notes

- `VerifySpeed::createVerification()` no longer needs the client IP address. The `$clientIpv4Address` argument is deprecated and ignored; use named arguments to skip it:

  ```php
  VerifySpeed::createVerification('sms-otp', phoneNumber: '+9647701234567');
  ```

- `VerifySpeed::validateOtp()` accepts codes of up to 6 characters. The API issues 5 or 6-digit codes, depending on your application's settings in the dashboard.
- `EncryptionTool::verifyVerificationToken()` rejects tokens older than 5 minutes. The check does not depend on PHP's default time zone, and `getDateOfVerification()` returns the date in UTC.

## Documentation

For detailed documentation, please visit [Docs](https://doc.verifyspeed.com/docs/about-verifySpeed)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.