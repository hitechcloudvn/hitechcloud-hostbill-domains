<p align="center"><img src="images/banner-en.png" alt="HiTechCloud Domain Registrar for HostBill"></p>

# HiTechCloud Domain Registrar for HostBill: showcase

**English** · [Tiếng Việt](SHOWCASE.vi.md) · [Back to README](../../README.md)

HostBill domain module for .vn and international names, paid from your credit.

Download: [PowerPoint](hitechcloud-hostbill-domains-en.pptx) · [PDF](hitechcloud-hostbill-domains-en.pdf)

## Domains handled where the invoice is

| Before | With this project |
| --- | --- |
| Staff copy registrant data into another portal for each .vn | The contact is created from HostBill with the .vn fields |
| A failed payment can turn into a second registration order | A retry never orders twice |
| Expiry dates in HostBill drift from the registry | synchInfo reads status and expiry date from the User API |

## What the Domain module does

<img src="images/features-en.png" alt="Registration; Transfer; Nameservers and DNS records; Lock, EPP, ID protection; Honest lookup; TLD cost prices">

## From the HostBill order to a registered name

<img src="images/flow-en.png" alt="Register called → Registrant contact → Order and payment → Pending, then synced">

## What you install

| Part | What it does |
| --- | --- |
| class.hitechcloud_domains.php | Domain module in includes/modules/Domain/hitechcloud_domains |
| Module settings | API token, environment, auto-pay, registrant contacts, currency |
| hitechcloud-hostbill-core | Required plugin: token, HTTP client on the PHP SDK, API log |

## Install on HostBill

1. Install and configure hitechcloud-hostbill-core
2. Unzip into the HostBill root
3. Activate HiTechCloud Domains with environment ote
4. Assign the module to your TLDs and set prices

```bash
unzip hitechcloud-hostbill-domains-<version>.zip \
  -d /path/to/hostbill

# Settings > Modules > Domain Modules
#   activate HiTechCloud Domains
#   environment: ote (test)
#   API token: empty = token of the core plugin
```

## What to know before assigning TLDs

- **Delete is refused.** The User API has no domain deletion, so the module returns an error
- **No glue records or contact edits.** Private nameservers and contact editing after registration are not offered
- **Core 0.1.1 or newer.** Earlier core versions return a wrong registrar lock state

## Deck preview

[<img src="images/deck-en.png" alt="Deck preview">](hitechcloud-hostbill-domains-en.pdf)
