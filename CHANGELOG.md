# Changelog

All notable changes to this library are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - Unreleased

Compatible with 1.0: code written for 1.0 keeps working without change. PHP 8.1 or higher is now required.

### Added

- Every documented route of the API is now covered:
  - `sendersAPI` (`/senders`): `getSenders()`, `getValidatedSenders()`, `getPendingSenders()`, `getBlockedSenders()`,
    `addSender()`, `addSenderWithDetails()`, `deleteSender()`, `deleteSenderWithDetails()`;
  - `trackingAPI` (`/status`, `/status/list`, `/replies`, `/statistics`): status by sending, message (token) or
    recipient, status over a period with pagination (`getStatusPage()`, which reads the `X-Next-After` header, and
    `getStatusForPeriod()`, which reads every page), list of the status codes, replies by sending, message or period,
    statistics by sending or period;
  - `historyAPI` (`/history`): `getHistory()` with the `type` and `source` filters, `getSending()`;
  - `toolsAPI`: `isApiHealthy()` (`/health`), `getPhoneNumbersInfo()` and `getPhoneNumberInfo()` (`/tools/msisdn`),
    `shortenUrl()` (`/shortenurl`).
- Unsubscribe and bounce lists with details (`details=1`): `getBlacklistEntries()` and `getBouncelistEntries()` return
  `ExclusionEntry` objects with the date each number was added and its origin (`ExclusionList::isDetailsComplete()`
  reads the `x-oxisms-details` header). The historical methods keep their `Id => number` format.
- `addToBlacklist()`, `removeFromBlacklist()`, `addToBouncelist()`, `removeFromBouncelist()`: accept a list of numbers
  and return a `ListUpdateResult` with the accepted (`getOK()`) and refused (`getErrors()`) numbers.
- `/cost`: `Sending::getCredits()` and `Sending::isInsufficientCredits()`.
- `/send` and `/cost`: `Sending::getOKRecipients()`, `getFilteredRecipients()`, `getInvalidRecipients()` return
  `SendingRecipient` objects (Token, MSISDN, Encoding, Cost, TextMessage, FilteredReason...), with the
  `FILTERED_*` constants for the reason of the filtering.
- `Message::setAllowReply()` / `isAllowReply()`: reply mode.
- `Recipient` constructor with optional phone number and meta data: `new Recipient("+33600000001", ["Name" => "Joe"])`.
- `Message::setScheduledDateTime()` also accepts a `DateTimeImmutable`.
- `User::getCreditsAmount()` (exact balance, with decimals), `User::isCreditsValidOn()`, `User::getRateForCountryCode()`.
- `OxiSmsException`: `getReason()` and `getDetails()` (e.g. `UNKNOWN_MERGE_FIELDS` with the missing fields),
  `getHttpStatus()`, `getResponseBody()`, `isNetworkError()`.
- Client options (third parameter of `OxiSmsClient`): `base_url`, `timeout` (30 s by default, there was none),
  `connect_timeout`, `max_retries` (retries on `429 Too Many Requests`, honoring `Retry-After`), `user_agent`,
  `handler` (to simulate the API in tests).
- Unit tests (PHPUnit, no network) and static analysis (PHPStan, level max): `composer test`, `composer analyse`.

### Fixed

- `$client->blacklistsAPI` and `$client->bouncesAPI` did not exist, although documented in the README.
- `getBlacklistedPhoneNumbers()` and `getBouncedPhoneNumbers()` always returned an empty list (with PHP warnings):
  they read a `data` field that the API never sends.
- `addPhoneNumberToBlacklist()` never worked: the parameter was named `"phonenumbers "` (trailing space), so the API
  received no number and answered 400.
- The add/remove methods of both lists always returned `false` (with a PHP warning): they tested a `Code` field that
  the API does not send. They now return `true` when every number was accepted.
- Phone numbers added to or removed from the lists are sent in the JSON body instead of the URL (personal data
  ends up in server logs).
- A recipient without meta data received the meta data of the previous recipient (`Message::jsonSerialize()`).
- `send()` threw a `TypeError` when no valid recipient was left (`SendingId` and `OK` are `null`).
- `getSendingId()` failed ("must not be accessed before initialization") on the answer of `/cost`; it now returns an
  empty string.
- `getUser()` threw a `TypeError` when the credits do not expire (`CreditsValidBefore` is `null`), and with a
  decimal credit sent as a string.
- `User::getCreditsValidBefore()` is now the last day of validity at 0:00 Paris time (it was read in the time zone of
  your server); the credits can be used during that whole day.
- Every object built from the API accepts `null` and unexpected types without failing; no getter fails on a missing
  field anymore (`Message::getMessage()` without text, `ScheduledSending`...). `ScheduledSending::getScheduledDateTime()`
  returns `null` when the API gives no date (it used to fail).
- Network errors (DNS, timeout, connection refused) caused a fatal error ("Call to undefined method getResponse()");
  they are now `OxiSmsException`s, with the original exception in `getPrevious()`.
- A valid but empty JSON answer (`[]`) was reported as "Invalid JSON answer".
- The `Authorization` header is now standard HTTP Basic (`Basic <base64>`).
- A message that can't be encoded as JSON (invalid UTF-8) threw a `TypeError`; it is now an `OxiSmsException`.
- A single HTTP client is shared by all the components (there was one per component).
- PHPDoc: the sender rules (3 to 11 alphanumeric characters with at least one letter, or 3 to 15 digits; alphanumeric
  senders must be validated in `/senders`), return types, links to the FAQ (now on faq.oxemis.com).

### Deprecated

- `BouncesAPI::deleteEmailInBouncelist()`: misnamed (it removes phone numbers). Use
  `BouncesAPI::deletePhoneNumberInBouncelist()`.

## [1.0.2] - 2025-11-25

### Fixed

- Compatibility with PHP 8.4 (explicit nullable parameters).

## [1.0.1] - 2024-10-01

### Fixed

- Missing property declarations in `OxiSmsClient`.

## [1.0.0] - 2024-04-17

- First version: account, sending, cost, scheduled sendings, unsubscribe and bounce lists.
