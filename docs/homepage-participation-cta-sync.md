# Upgrade 28/12/2026 – Task 02 – Tách CTA trang chủ

## Mục tiêu
Tách hai lối tham gia ở đầu và cuối trang chủ cho khách.

## Trạng thái
DONE (28/12/2026, phạm vi Task 02)

## Hiện trạng trước khi chỉnh sửa
Task 01 có 12 file sửa và một tracking mới, giữ nguyên. Trang welcome include competition.home.
Cả hai nút dùng joinUrl dẫn khách tới register và tài khoản đăng nhập tới homeRoute().

## Các file source code liên quan
resources/views/competition/home.blade.php, resources/css/competition.css, tests/Feature/LandingPageTest.php.
Đã kiểm tra routes/web.php, LandingPageController, PublicDealerController và RegisteredUserController.

## Những thay đổi đã thực hiện
Đã đối chiếu tài liệu website-competition-desktop-mobile-sync.md và Figma B01
150:233, 223:1584, 214:457.
Hai vị trí dùng chung danh sách route và nhãn. Dùng lại wc-button, icon join và join-red.
Mobile đặt Khám phá ở hàng dưới, tăng tương phản nút và ghi chú trên nền ảnh,
xếp dọc hai nút cuối trang. Test kiểm tra nhãn, href từng vị trí và view đích.

## Quyết định kỹ thuật quan trọng
Yêu cầu mới thay thế CTA khách đơn trong B01. Dùng dealers.index và register.
Giữ luồng tài khoản đã đăng nhập và liên kết khám phá.

## Kết quả kiểm thử
Đã xác nhận .env.testing, phpunit.xml, guard TestDatabase và MySQL local toyota_testing
tách biệt toyota. Chạy PHPUnit với RefreshDatabaseState::$migrated=true qua php -r
để dùng schema test hiện có và transaction, không migrate.

- PASS npm.cmd run build, php -l tests/Feature/LandingPageTest.php, git diff --check
  (cảnh báo chuẩn hoá CRLF của CSS).
- PASS php vendor/bin/phpunit --do-not-cache-result với LandingPageTest, PublicDealerDirectoryTest,
  AccountRegistrationApprovalTest và --filter 'test_guest_participation|test_landing_has|test_authenticated_cta|test_both_roles_register|test_directory_orders|test_malformed_registration'.
  7/7 ca, 87 assertions. Riêng LandingPageTest chạy đủ 9 ca đạt 8, một lỗi cũ bên dưới.
- PASS Chrome headless qua Playwright và php -S 127.0.0.1:18956 -t public ở môi trường testing.
  Đo chiều rộng trang, nút và vùng chứa tại 320, 360, 390, 767, 768, 1024, 1200, 1440px.
  Không tràn ngang, không xuống dòng trong nút. Đã chụp và xem ảnh desktop/mobile.
  12 lượt click ở 320, 390 và 1440px từ cả hai vị trí tới /dealers và /register đều đúng.

## Những lỗi còn tồn tại
test_top_three_limit_and_query_count_are_constant đếm 6 truy vấn thay vì 5.
Kiểm tra lại bằng --filter test_top_three_limit trên bản git archive HEAD 11f26c5
tái hiện cùng lỗi. Không thay ngân sách truy vấn.

## Task hoặc bước tiếp theo
Theo dõi lỗi đếm truy vấn riêng. Không deploy.
