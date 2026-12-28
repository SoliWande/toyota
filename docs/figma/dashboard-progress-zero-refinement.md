# Task 11 – Thanh tiến độ Tổng quan Admin
## Mục tiêu
Hiển thị đúng hai tỷ lệ, chỉ giữ nền khi bằng 0 hoặc null. Giữ nguyên số liệu và kiểu C01.
## Trạng thái
DONE trong phạm vi hiển thị hai thanh C01 desktop.
## Hiện trạng trước khi chỉnh sửa
Theo phase-p02-admin-overview.md, hai thanh trang trí chưa có công thức. Blade luôn render i, CSS ấn định 62% và 24%. Không có JS, pseudo-element, min-width, padding hoặc border tạo đoạn đỏ. Các thay đổi hero, C07 và tracking cũ đã có sẵn.
## Các file source code liên quan
resources/views/admin/dashboard.blade.php, resources/css/admin-overview.css, tests/Feature/AdminDashboardTest.php. Đọc app/Http/Controllers/Admin/DashboardController.php để đối chiếu các số đếm.
## Những thay đổi đã thực hiện
Blade tính tỷ lệ từ số đếm có sẵn, bỏ phần tử đỏ khi tử hoặc mẫu không dương, giới hạn 100%. CSS bỏ 62% và 24%, giữ nền, chiều cao 6px, màu và bo góc. Thêm test hồi quy cho cả hai thanh.
## Quyết định kỹ thuật quan trọng
Ngày 28/12/2026, yêu cầu Task 11 thay hiển thị cố định P02. Chưa có mục tiêu tháng nên dùng approved_month / month_submissions cùng phạm vi submitted_at. Thanh phụ dùng qualified_dealers / dealers đúng nhãn. Không đổi truy vấn hoặc đặt chỉ tiêu giả.
## Kết quả kiểm thử
PASS npm.cmd run build, php -l tests/Feature/AdminDashboardTest.php, git diff --check.
PHPUnit 12.5.40 trên PHP 8.5.11, APP_ENV=testing, MySQL 127.0.0.1 toyota_testing xác minh qua CallAuditFreezeFixtures::assertLocal và TestDatabase. Lệnh php vendor/bin/phpunit --colors=never --do-not-cache-result tests/Feature/AdminDashboardTest.php đạt 17/18 ca, 92 assertions. Test mới PASS cả 9 tổ hợp.
Chrome headless qua Playwright 1440×1000, fixture HTML render từ controller và Blade trên DB test, CSS build thực tế. Đã xem screenshot 0%, 1%, 50%, 100%, null. Trên nền 508×6px cả hai thanh có chiều rộng đỏ lần lượt 0, 5.078125, 254, 508, 0px. Đo thêm 1/0, 110/100, -1/100, 1/8 lần lượt 0, 508, 0, 63.5px. Không có pseudo-element, màu nền #f2f2f5 và phần đỏ #eb0a1e đúng CSS cũ. Không truy cập frame Figma trực tiếp, đối chiếu hình học P02 và source.
## Những lỗi còn tồn tại
FAIL test_pending_relations_are_eager_loaded_and_private_fields_are_not_rendered đếm 18 truy vấn thay vì tối đa 17, đã ghi trong docs/vietnam-ranking-timezone.md dòng 208–210. Không sửa truy vấn hoặc ngưỡng test.
## Task hoặc bước tiếp theo
Theo dõi riêng số truy vấn dashboard. Không deploy production.
