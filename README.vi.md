<p align="center"><img src="docs/presentation/images/banner-vi.png" alt="HiTechCloud Tên miền cho HostBill: Module tên miền HostBill cho .vn và tên quốc tế, trả bằng số dư của bạn"></p>

# HiTechCloud Tên miền cho HostBill

[English](README.md) · **Tiếng Việt**

Module Domain HostBill `hitechcloud_domains` dành cho đại lý HiTechCloud. Module đăng ký, chuyển về, gia hạn và quản lý tên miền qua User API công khai của [my.hitechcloud.vn](https://my.hitechcloud.vn). Cần plugin lõi [hitechcloud-hostbill-core](https://github.com/hitechcloudvn/hitechcloud-hostbill-core) từ bản 0.1.1.

**Showcase**: [tính năng, luồng xử lý, thành phần](docs/presentation/SHOWCASE.vi.md) · **Bài giới thiệu**: [PowerPoint](docs/presentation/hitechcloud-hostbill-domains-vi.pptx), [PDF](docs/presentation/hitechcloud-hostbill-domains-vi.pdf)

<p align="center"><img src="docs/presentation/images/features-vi.png" alt="Module Domain làm được gì: Đăng ký; Chuyển về; Nameserver và bản ghi DNS; Khoá, EPP, ẩn thông tin; Tra cứu trung thực; Giá vốn TLD"></p>

## Cách hoạt động

<p align="center"><img src="docs/presentation/images/flow-vi.png" alt="HostBill gọi Register → Liên hệ chủ thể → Đặt đơn và trả tiền → Chờ rồi đồng bộ"></p>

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

## Tài liệu dự án

[Giấy phép](LICENSE) · [Chính sách bảo mật](SECURITY.md) · [Đóng góp](CONTRIBUTING.md) · [Quy tắc ứng xử](CODE_OF_CONDUCT.md) · [Hỗ trợ](SUPPORT.md) · [Nhật ký thay đổi](CHANGELOG.md)
