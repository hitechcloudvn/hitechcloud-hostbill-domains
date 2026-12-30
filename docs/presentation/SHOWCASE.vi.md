<p align="center"><img src="images/banner-vi.png" alt="HiTechCloud Tên miền cho HostBill"></p>

# Showcase: HiTechCloud Tên miền cho HostBill

[English](SHOWCASE.md) · **Tiếng Việt** · [Về README](../../README.vi.md)

Module tên miền HostBill cho .vn và tên quốc tế, trả bằng số dư của bạn.

Tải về: [PowerPoint](hitechcloud-hostbill-domains-vi.pptx) · [PDF](hitechcloud-hostbill-domains-vi.pdf)

## Xử lý tên miền ngay nơi có hoá đơn

| Trước đây | Với dự án này |
| --- | --- |
| Nhân viên chép thông tin chủ thể .vn sang cổng khác cho từng tên | Liên hệ được tạo từ dữ liệu HostBill, đủ trường cho .vn |
| Thanh toán lỗi dễ thành đặt trùng đơn đăng ký | Chạy lại không đặt đơn thứ hai |
| Ngày hết hạn trong HostBill lệch với thực tế | synchInfo đọc trạng thái và ngày hết hạn từ User API |

## Module Domain làm được gì

<img src="images/features-vi.png" alt="Đăng ký; Chuyển về; Nameserver và bản ghi DNS; Khoá, EPP, ẩn thông tin; Tra cứu trung thực; Giá vốn TLD">

## Từ đơn HostBill đến tên miền đã đăng ký

<img src="images/flow-vi.png" alt="HostBill gọi Register → Liên hệ chủ thể → Đặt đơn và trả tiền → Chờ rồi đồng bộ">

## Bạn cài những gì

| Thành phần | Nhiệm vụ |
| --- | --- |
| class.hitechcloud_domains.php | Module Domain trong includes/modules/Domain/hitechcloud_domains |
| Cấu hình module | Token API, môi trường, tự trả tiền, liên hệ chủ thể, tiền tệ |
| hitechcloud-hostbill-core | Plugin bắt buộc: token, HTTP client dùng SDK PHP, nhật ký API |

## Cài lên HostBill

1. Cài và cấu hình hitechcloud-hostbill-core
2. Giải nén vào thư mục gốc HostBill
3. Kích hoạt HiTechCloud Domains với môi trường ote
4. Gán module cho các đuôi tên miền và đặt giá

```bash
unzip hitechcloud-hostbill-domains-<version>.zip \
  -d /path/to/hostbill

# Settings > Modules > Domain Modules
#   activate HiTechCloud Domains
#   environment: ote (test)
#   API token: empty = token of the core plugin
```

## Cần biết trước khi gán đuôi tên miền

- **Lệnh xoá bị từ chối.** User API không có xoá tên miền nên module trả về lỗi
- **Không glue record, không sửa liên hệ.** Không có nameserver riêng và không sửa được liên hệ sau khi đăng ký
- **Cần lõi từ 0.1.1.** Bản lõi cũ hơn trả về sai trạng thái khoá tên miền

## Xem trước bài giới thiệu

[<img src="images/deck-vi.png" alt="Xem trước bài giới thiệu">](hitechcloud-hostbill-domains-vi.pdf)
