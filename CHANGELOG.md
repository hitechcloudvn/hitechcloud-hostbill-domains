# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.1] - 2026-12-27

### Fixed
- `getRegistrarLock()` returned the wrong value (empty / unlocked) because the lock state was not read from `registrar_lock`, the key the User API returns from `GET /domain/@id/reglock`. Fixed in the core `DomainRegistrar::isLocked()`; **requires the core 0.1.1 or newer**. Tests cover the real response shape.

## [0.1.0] - 2026-12-27

### Added
- First release: HiTechCloud domains — HostBill Domain module.
- Domain module `hitechcloud_domains`: register, transfer, renew (order + pay from credit, never twice), nameservers, registrar lock, EPP code, ID protection, DNS records, sync, availability lookup, TLD prices; registrant contact created upstream with the Vietnamese fields (.vn). Deletion and glue records are refused (no User API route).
