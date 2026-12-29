# Task 19 – Xuất standee khổ lớn

## Mục tiêu

Giữ mẫu A4 hiện hành. Chuẩn bị cấu hình khổ A3, 600 × 1600 mm và 800 × 1800 mm, xuất đúng kích thước khi có mẫu Toyota duyệt và hiển thị trạng thái chờ khi chưa có.

## Trạng thái

DONE — hoàn tất cơ chế xuất khổ lớn và kiểm thử phạm vi Task 19. Ba khổ lớn chờ artwork đã duyệt.

## Hiện trạng trước khi chỉnh sửa

Đã đọc tracking B09/B10 và C04/P03, đối chiếu lại routes, phân quyền, dashboard Quản lý đại lý, panel Admin và test. A4 là PDF một trang do PHP GD kết xuất, với ảnh 2480 × 3508 px, QR canonical qua DealerProfile và link PDF. Admin dùng endpoint PDF/PNG cùng panel, Quản lý tải PDF của đại lý mình. Mẫu Toyota cho A3 và hai khổ standee chưa được cung cấp. Thay đổi Task 18 có sẵn trong working tree.

## Các file source code liên quan

- Khổ in và template trong `config/dealer-standee.php`. Xuất PDF qua `app/Services/{DealerStandee,LargeDealerStandee,StandeePdf}.php`.
- Hai điểm tải trong `app/Http/Controllers/{Admin/DealerController,Dealer/StandeeController}.php`.
- Lựa chọn kích thước trong `resources/views/components/dealer-standee-sizes.blade.php`, `resources/views/admin/dealers/index.blade.php` và `resources/views/dealer/dashboard.blade.php`.
- Hồi quy trong `tests/Feature/DealerStandeeTest.php`. Đối chiếu `DealerProfile.php`, route đã có và JS tải của Admin.

## Những thay đổi đã thực hiện

- Thêm danh sách khổ khác trong hai màn hình đang tải A4. A3 và hai khổ standee hiển thị **Chờ cập nhật mẫu** mặc định. Gọi trực tiếp PDF cho khổ chưa sẵn sàng trả 409, khổ sai trả 422. URL không có tham số `size` vẫn tải A4.
- Giữ artwork, kích thước trang, link và filename A4 hiện hành. Tách phần ghi PDF một trang để dùng chung. Khổ mới lấy QR từ ma trận BaconQrCode và URL canonical của Dealer, vẽ module bằng hình chữ nhật PDF, có khoảng trắng bốn module.

## Quyết định kỹ thuật quan trọng

- Thông số vật lý ở `sizes`. Artwork duyệt theo từng khổ ở `templates`. Khổ mới dùng đơn vị point PDF, đổi từ mm theo `mm × 72 / 25.4`. [Hệ tọa độ PDF](https://opensource.adobe.com/dc-acrobat-sdk-docs/library/interapp/IAC_API_CoordinateSystems.html)
- Chọn ngưỡng nền cho giai đoạn chuẩn bị là 300 DPI cho A3 và 150 DPI cho hai khổ standee. Kiểm tra tỷ lệ và kích thước pixel trước khi cho tải. Ảnh nền JPEG được nhúng trực tiếp. Tên và URL dùng font Roboto Light có ký tự tiếng Việt, tự co trong vùng in, để nền hiển thị quanh chữ. QR vuông tối thiểu 30 mm và độc lập với nền. [Khoảng trắng QR](https://www.qrcode.com/en/faq.html?lang=en)
- Quyền Admin và Quản lý vẫn dùng route, policy, throttle và đại lý của phiên đăng nhập hiện hành. Không có migration hoặc dependency production mới.

## Kết quả kiểm thử

- `php vendor/bin/phpunit --bootstrap tests/Fixtures/p09_final_bootstrap.php` trên MySQL 8.0.30 cách ly `127.0.0.1:43319/toyota_testing`, guard xác nhận database/data directory và chặn DDL. Các suite `DealerStandeeTest`, `DealerDashboardTest`, `DealerProfileTest` đạt **20 test / 387 assertion**. Kiểm tra RGB JPEG sai độ phân giải bị từ chối, khổ mới đúng MediaBox, QR dạng hình vector và nhánh chưa có mẫu.
- Thêm `DealerManagementTest` vào lượt rộng cho kết quả **65 test / 670 assertion, 1 FAIL** ở assertion `standing` của C04. Chạy lại cùng test trên source HEAD trước task tái hiện đúng lỗi.
- PyMuPDF và ZXing-C++ trên PDF fixture xác nhận bốn kích thước trang 210 × 297, 297 × 420, 600 × 1600 và 800 × 1800 mm trong sai số dưới 0,001 mm. Giải mã đúng cùng URL ở 72 và 144 DPI cho cả bốn khổ. PDF A4 trùng từng byte với source trước task trên cùng fixture.
- Chrome/Playwright chạy với HTML render từ Laravel và response file fixture. Đã kiểm tra Admin 1440 px và Quản lý 390 px, mở danh sách chờ, tải A4 và kiểm tra overflow. Ảnh QA trong `.laravel-tools/standee-pdf-qa/` thuộc vùng Git bỏ qua.
- PHP lint, Pint các file PHP thay đổi và `git diff --check` đều PASS. Đã xóa JPEG test khỏi đường dẫn template và dừng MySQL cách ly. Không migrate/seed trong Task 19.

## Những lỗi còn tồn tại

Chưa có mẫu Toyota duyệt để đối chiếu artwork và quét bản in thật. Một lỗi xếp hạng C04 đã tái hiện từ trước task. Kết quả lịch sử B09/P03 vẫn phản ánh các lượt đó.

## Task hoặc bước tiếp theo

Sau khi Toyota duyệt từng mẫu, đặt nền JPEG RGB 8-bit, đúng tỷ lệ khổ, tại `resources/standee/templates/`. Nền không chứa sẵn tên, URL hoặc QR của đại lý. Nhập tên file và vị trí do bản thiết kế chỉ định trong `config/dealer-standee.php`, mục `templates` dưới khóa `a3`, `600x1600` hoặc `800x1800`.

| Trường template | Giá trị |
| --- | --- |
| `background` | Tên file JPEG trong thư mục template |
| `qr` | `[x, y, rộng, cao]` tính bằng mm từ góc trên trái. Cạnh vuông tính cả khoảng trắng. |
| `dealer_name`, `registration_url` | `[x, y, rộng, cao, cỡ_chữ_tối_đa_pt]` tính từ góc trên trái. Chữ đen căn giữa trong vùng. |

Ba vùng phải nằm trong trang và tách nhau. Mốc pixel tối thiểu theo hai trục là 3508 × 4961 cho A3, 3544 × 9449 cho 600 × 1600 mm và 4725 × 10630 cho 800 × 1800 mm. Khi xuất JPEG, chọn kích thước pixel thỏa cả mốc và tỷ lệ. Sau khi thêm cấu hình, chạy `php artisan config:cache` theo quy trình release, kiểm tra PDF ở Actual Size và quét QR trên bản in thử. Task 19 chưa deploy production.
