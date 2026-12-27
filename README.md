# HiTechCloud domains for HostBill

[Tiếng Việt](README.vi.md)

HostBill Domain module `hitechcloud_domains`: register, transfer and manage domains through the
public User API of my.hitechcloud.vn. Needs the core plugin
[hitechcloud-hostbill-core](https://github.com/hitechcloudvn/hitechcloud-hostbill-core).

## Function mapping

| HostBill function | Upstream |
|---|---|
| Register | Availability check, registrant contact (`POST /contact` with the Vietnamese fields needed for .vn), `POST /domain/order`, invoice paid from credit; domain set to Pending Registration. A retry never orders twice |
| Transfer | Same with the EPP code; domain set to Pending Transfer |
| Renew | `POST /domain/{id}/renew`, paid from credit |
| getNameServers / updateNameServers | `GET` / `PUT /domain/{id}/ns` |
| getRegistrarLock / updateRegistrarLock | `GET` / `PUT /domain/{id}/reglock` |
| getEppCode | `GET /domain/{id}/epp` |
| updateIDProtection | `PUT /domain/{id}/idprotection`; refused for .vn |
| getDNSmanagement / updateDNSManagement | `/domain/{id}/dns`, records changed by difference |
| synchInfo | Status and expiry date from `GET /domain/{id}` |
| lookupDomain | `POST /domain/lookup`; an unknown answer is not reported as available |
| getDomainPrices | TLD cost prices (apply your margin in HostBill) |
| Delete | Refused with an error: the User API has no domain deletion |

Not offered by the User API: private nameservers (glue records), contact editing after registration.

## Installation

1. Install and configure [hitechcloud-hostbill-core](https://github.com/hitechcloudvn/hitechcloud-hostbill-core).
2. Unzip `hitechcloud-hostbill-domains-<version>.zip` into the HostBill root
   (`includes/modules/Domain/hitechcloud_domains`).
3. Settings → Modules → Domain Modules → activate **HiTechCloud Domains**: API token (empty = token
   of the core plugin), environment (`ote` to test), auto-pay, registrant contacts, currency.
4. Assign the registrar to your TLDs and set prices.

## Development

`git clone https://github.com/hitechcloudvn/hitechcloud-hostbill-core core && composer install --working-dir=core`,
then `core/includes/modules/Other/hitechcloud_reseller/vendor/bin/phpunit`.

## License

MIT, see [LICENSE](LICENSE).
