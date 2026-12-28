# Upgrade 28/12/2026 – Task 01 – Facebook Group theo dòng xe

## Mục tiêu
Chọn nhóm từ hồ sơ đã lưu tại trang thành công và kết quả tra cứu.

## Trạng thái
DONE (28/12/2026, phạm vi Task 01)

## Hiện trạng trước khi chỉnh sửa
Git sạch. Hai trang dùng group_url cố định. Component link chưa chấp nhận web.facebook.com.
Không có enum dòng xe. DealerRegistrationDraft::VEHICLES xác định Veloz, Hilux, Fortuner, FJ
cho vehicle_description. Sales dùng mã chữ thường từ config/vehicles.php cho vehicle_model
(không có FJ trong danh sách Sales). Hai cột là chuỗi, không cast enum.

## Các file source code liên quan
CustomerSubmission, DealerRegistrationReceipt, RegistrationLookupStateResolver, config/dealer-registration.php,
Blade success, lookup-next, link và các test Feature tương ứng.

## Những thay đổi đã thực hiện
Đã kiểm tra routes, luồng lưu, biên nhận và DTO tra cứu. Thêm CustomerSubmission::facebookGroupUrl()
và hai URL trong config. DealerRegistrationReceipt đọc lại hồ sơ theo submission_id và dealer_id
sau khi kiểm tra biên nhận. RegistrationLookupStateResolver dùng hồ sơ đã tải ở trạng thái not_requested.
Blade nhận group_url và link cho phép web.facebook.com. Bổ sung test đăng ký, tra cứu và cập nhật kỳ vọng cũ.

## Quyết định kỹ thuật quan trọng
Yêu cầu 28/12 thay thế quy tắc URL duy nhất trong docs/figma/d04-success-ui-refinement.md
cho hai trang. Giữ nguyên kiểm tra quyền biên nhận. Không suy đoán nhóm khi thiếu dữ liệu.
Ưu tiên vehicle_description, dùng vehicle_model nếu mô tả trống. So khớp chính xác sau trim
và hạ chữ. Veloz dùng toyotavnveloz, Hilux/Fortuner/FJ dùng 376631239337942.
Giá trị khác trả null để component hiển thị nút vô hiệu hóa. Giữ nguyên nút riêng
“Mở group Facebook” của thành viên và nút bước 1 ngoài phạm vi.

## Kết quả kiểm thử
Đã kiểm tra phpunit.xml, .env.testing, Tests\Support\TestDatabase và SELECT DATABASE()
trên MySQL local, toyota_testing tách biệt toyota, bảng customer_submissions trống.
Sau test số hồ sơ vẫn là 0. PHP 8.5.11, PHPUnit 12.5.40.

- PASS khi chạy php vendor/bin/phpunit --do-not-cache-result --filter 'saved_vehicle_controls|historical_model_or_missing' trên hai file DealerRegistrationFinalTest và RegistrationLookupStatesTest.
  11/11 ca, 121 assertions. Kiểm tra cả hai trang với bốn dòng đăng ký mới, sửa dòng sau đăng ký,
  fixture hồ sơ cũ có biên nhận, null, khoảng trắng và Camry. FJ cũ là fixture kiểm tra mã fj.
- Chạy php vendor/bin/phpunit --do-not-cache-result với năm file trong tests/Feature gồm
  DealerRegistrationFinalTest.php, DealerRegistrationSuccessPresentationTest.php,
  RegistrationLookupStatesTest.php, RegistrationLookupResultPanelTest.php và RegistrationBusinessIntegrationTest.php.
  99/101 đạt, 1280 assertions. Hai lỗi ODO mô tả bên dưới.
- PASS php -l trên 12 file và git diff --check (cảnh báo CRLF ở hai Blade).
- Kiểm tra href HTML do Laravel render, chưa mở Facebook bên ngoài hay so ảnh giao diện.

## Những lỗi còn tồn tại
Không còn lỗi liên quan Task 01. Hai ca ODO 0 và 25000 tại RegistrationBusinessIntegrationTest.php:312
thiếu nhãn Số km (ODO). Đã tái hiện cả hai khi chạy --filter test_registered_odo_is_available
trên bản git archive HEAD 11f26c5 tách riêng. Kết quả hiện tại khác báo cáo lịch sử
docs/figma/phase-2c-1-integration.md về hiển thị ODO. Không sửa ngoài phạm vi.

## Task hoặc bước tiếp theo
Theo dõi ODO riêng. Không migration, không deploy.
