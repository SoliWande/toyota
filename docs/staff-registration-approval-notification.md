# Upgrade 28/12/2026 – Task 04 – Đăng ký và email phê duyệt Sales

## Mục tiêu
Thông báo sau đăng ký Sales, xử lý email pending, kiểm tra điện thoại và URL Facebook,
gửi thư sau commit cho cả hai luồng duyệt Sales.

## Trạng thái
DONE (28/12/2026, phạm vi triển khai và test cách ly)

## Hiện trạng trước khi chỉnh sửa
Đã kiểm tra AGENTS.md, tracking Task 03, account-registration-approval-sync.md,
account-status-password-recovery-sync.md và facebook-share-link-refinement.md.
Giữ 22 file đã sửa và các file mới của Task 01–03. User không implements MustVerifyEmail.
RegisterRequest chuẩn hóa phone nhưng chấp nhận 9–15 chữ số và email trùng báo chung.
Trang status dùng flash chung. Action duyệt chưa gửi thư. Form tài khoản không có Facebook.
FacebookUrlNormalizer hỗ trợ các dạng yêu cầu, nhưng Sales dùng type=url và bổ sung
đòi scheme khác backend, lỗi hiển thị không thống nhất.

## Các file source code liên quan
RegisterRequest, RegisteredUserController, AccountStatusController, ReviewAccountRegistration,
RegistrationPhone, FacebookUrlNormalizer, form Sales, QR và bổ sung, Blade, JS và test liên quan.

## Những thay đổi đã thực hiện
Đã rà route, validation, transaction Task 03, cấu hình và kiểm thử hiện có.
RegisteredUserController đặt flash riêng cho lần đăng ký Sales thành công. account-status
dùng tiêu đề và hai đoạn do người dùng cung cấp. Các lần xem trạng thái khác giữ luồng cũ.
RegisterRequest chỉ truy vấn status theo email chuẩn hóa khi phần còn lại hợp lệ, xử lý
cả trùng phát sinh khi INSERT. Giữ unique index, không ghi vào tài khoản trùng.
RegistrationPhone xử lý +84, 0084, khoảng trắng và ký tự phân cách. Backend và JS
áp dụng quy tắc đăng ký hiện có 0[1-9] và 8–9 chữ số tiếp theo. Không unique phone.

Tách JS registration-validation.js dùng chung cho account, staff-pages và dealer-registration.
Kiểm tra hostname bằng URL, đối chiếu authority gốc, giữ quy tắc đường dẫn và ID.
Sales và bổ sung dùng inputmode=url, QR giữ input hiện có. Đồng bộ thông báo ở Blade,
SubmissionRequest, DealerRegistrationFinalController và RegistrationSupplementController.
Không tái hiện lỗi với 8 URL đầy đủ trên normalizer PHP trước sửa. Giữ quy tắc và khóa
đối chiếu của facebook-share-link-refinement.md, chỉ thay các chỗ kiểm tra không đồng nhất.

## Quyết định kỹ thuật quan trọng
Chỉ hứa email phê duyệt với Sales. Không thêm trường Facebook cho tài khoản.
Giữ throttle registration 5 lần/giờ/IP. Không gọi Facebook để kiểm tra URL.
Thông báo trùng theo yêu cầu cho phép nhận biết email pending nếu gửi đủ dữ liệu hợp lệ.
Không trả tên, đại lý, số điện thoại hay lý do xét duyệt. Không có endpoint dò email riêng.
ReviewAccountRegistration của Task 03 chỉ đăng ký DB::afterCommit khi Sales chuyển pending
sang active. Dùng StaffAccountApproved và mail.staff-account-approved với dữ liệu escape,
APP_URL và route login tương đối. Transaction, khóa dòng và audit giữ nguyên.
Gửi đồng bộ một lần, không thay queue, không tự retry. Lỗi ghi review_id, sales_id và loại
exception, không ghi nội dung exception, email, mật khẩu hoặc thông tin SMTP.

## Kết quả kiểm thử
PASS php docs/figma/qa/competition-db-check.php, MySQL loopback toyota_testing, 23 bảng.
Mail local cấu hình SMTP có host, port, credentials, mã hóa và địa chỉ gửi.
Không phải môi trường production, APP_URL chưa dùng HTTPS. Không kết nối SMTP thật.

- PASS PHP 8.5.11, PHPUnit 12.5.40, 232 test / 1925 assertions, gồm 23 ca mới.
  Biến tiến trình MAIL_MAILER=array, CACHE_DRIVER=array. Dùng Mail::fake, Notification::fake,
  Http::fake và mock TransportException. Xác minh cả transaction ngoài cùng, rollback,
  duyệt lặp, cả hai vai trò, không gửi lúc tạo, từ chối hoặc kích hoạt lại, 8 URL và URL giả.

```sh
php vendor/bin/phpunit --bootstrap docs/figma/qa/competition-test-bootstrap.php --do-not-cache-result tests/Feature/StaffRegistrationNotificationTest.php tests/Feature/AuthenticationTest.php tests/Feature/AccountRegistrationApprovalTest.php tests/Feature/AccountStatusPresentationTest.php tests/Feature/CustomerSubmissionTest.php tests/Feature/DealerRegistrationStepTwoValidationTest.php tests/Feature/DealerRegistrationFinalTest.php tests/Feature/RegistrationLookupStatesTest.php tests/Unit/FacebookProfileUrlTest.php
```

- PASS npm.cmd run build. Chạy node lần lượt với frontend-check.mjs, step-two-validation-check.mjs,
  supplement-validation-check.mjs và lookup-validation-check.mjs trong docs/figma/qa.
  Lần đầu lỗi kỳ vọng thông báo cũ và selector giả lập trả loading cho cả vùng tổng hợp lỗi.
  Đã cập nhật fixture để chỉ trả loading đúng selector. Cả bốn script đều đạt.
- PASS Chrome headless qua Playwright, 1440, 768, 390, 320px. HTML được tạo bằng
  PHPUnit trong transaction (1 test / 11 assertions riêng). Kiểm tra form tài khoản,
  thành công, email trùng và khai báo Sales, thông báo native của phone và Facebook.
  Đã xem ảnh desktop/mobile, không tràn ngang. Đây là kiểm tra fixture và asset build.

## Những lỗi còn tồn tại
Chưa xác minh SMTP thực, khả năng thư vào inbox hoặc cấu hình production.
Không bảo đảm gửi lại khi tiến trình dừng sau commit hoặc mailer lỗi.

## Task hoặc bước tiếp theo
Khi triển khai, kiểm tra APP_URL HTTPS và SMTP thực, build Vite, làm mới cache cấu hình,
Blade theo quy trình dự án, kiểm tra hộp thư thử nghiệm được phép và log lỗi.
Không cần migration. Không deploy trong task này.
