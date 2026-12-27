# HiTechCloud tên miền cho HostBill

[English](README.md)

Module Domain HostBill `hitechcloud_domains`: đăng ký, chuyển về và quản lý tên miền qua User API
công khai của my.hitechcloud.vn. Cần plugin lõi
[hitechcloud-hostbill-core](https://github.com/hitechcloudvn/hitechcloud-hostbill-core).

## Ánh xạ hàm

| Hàm HostBill | Upstream |
|---|---|
| Register | Kiểm tra còn trống, tạo contact chủ thể (`POST /contact` kèm trường Việt Nam cần cho .vn), `POST /domain/order`, trả hoá đơn bằng số dư; tên miền chuyển Pending Registration. Chạy lại không đặt đơn thứ hai |
| Transfer | Như trên kèm mã EPP; tên miền chuyển Pending Transfer |
| Renew | `POST /domain/{id}/renew`, trả bằng số dư |
| getNameServers / updateNameServers | `GET` / `PUT /domain/{id}/ns` |
| getRegistrarLock / updateRegistrarLock | `GET` / `PUT /domain/{id}/reglock` |
| getEppCode | `GET /domain/{id}/epp` |
| updateIDProtection | `PUT /domain/{id}/idprotection`; từ chối với .vn |
| getDNSmanagement / updateDNSManagement | `/domain/{id}/dns`, đổi bản ghi theo chênh lệch |
| synchInfo | Trạng thái và ngày hết hạn từ `GET /domain/{id}` |
| lookupDomain | `POST /domain/lookup`; kết quả không rõ không bị báo là còn trống |
| getDomainPrices | Giá vốn TLD (đặt lợi nhuận trong HostBill) |
| Delete | Báo lỗi: User API không có xoá tên miền |

User API không có: nameserver riêng (glue record), sửa contact sau khi đăng ký.

## Cài đặt

1. Cài và cấu hình [hitechcloud-hostbill-core](https://github.com/hitechcloudvn/hitechcloud-hostbill-core).
2. Giải nén `hitechcloud-hostbill-domains-<version>.zip` vào thư mục gốc HostBill
   (`includes/modules/Domain/hitechcloud_domains`).
3. Settings → Modules → Domain Modules → kích hoạt **HiTechCloud Domains**: API token (để trống =
   token của plugin lõi), môi trường (`ote` khi thử), tự trả tiền, tạo contact chủ thể, tiền tệ.
4. Gán registrar cho các TLD và đặt giá bán.

## Phát triển

`git clone https://github.com/hitechcloudvn/hitechcloud-hostbill-core core && composer install --working-dir=core`,
rồi chạy `core/includes/modules/Other/hitechcloud_reseller/vendor/bin/phpunit`.

## Giấy phép

MIT, xem [LICENSE](LICENSE).
