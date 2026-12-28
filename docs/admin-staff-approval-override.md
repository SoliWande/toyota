# Upgrade 28/12/2026 – Task 03 – Admin duyệt thay Sales

## Mục tiêu
Admin duyệt từng Sales pending ở mọi tuổi hồ sơ, nhắc đúng quản lý khi có người nhận.

## Trạng thái
DONE (28/12/2026)

## Hiện trạng trước khi chỉnh sửa
Task 01 và 02 có 15 file sửa và hai tracking mới. C06 lọc quá 72 giờ, khóa cứng
hai nút. JS chỉ gắn form Manager. Policy chỉ cho Manager cùng đại lý duyệt Sales.
Không có thông báo nhắc riêng. User dùng Notifiable và ứng dụng có mailer Laravel.

## Các file source code liên quan
routes/web.php, DealerRegistrationController, ReviewAccountRegistrationRequest,
ReviewAccountRegistration, UserPolicy, User, Dealer, ModerationReview, Blade và JS C06,
AccountRegistrationApprovalTest.

## Những thay đổi đã thực hiện
Đã kiểm tra quyền, route, transaction, audit và modal dùng chung.
Thêm route POST admin.dealer-registrations.staff giới hạn override/remind và
app/Http/Requests/Admin/StaffApprovalRequest.php. Controller C06 lấy toàn bộ Sales pending,
sắp theo lần gửi gần nhất của từng hồ sơ, người chờ lâu lên trước. Giữ tham số tab=overdue
cho liên kết cũ, đổi nhãn thành Sales chờ duyệt. Giữ nguyên chỉ số quá hạn ở dashboard.
Tái dùng x-admin.modal, luồng fetch cập nhật danh sách và toast. Không sửa CSS.
Thêm app/Notifications/StaffApprovalReminder.php qua mailer Laravel, không đổi cấu hình.

## Quyết định kỹ thuật quan trọng
Yêu cầu 28/12 thay thế giới hạn trong docs/figma/phase-p05-admin-account-approval.md
và docs/figma/account-registration-approval-sync.md riêng với thao tác C06 mới.
Giữ luồng Manager và route Sales cũ, giữ khóa dòng và kiểm tra đại lý hoạt động.
UserPolicy kiểm tra Admin active. ReviewAccountRegistration xác thực lại quyền sau khi khóa
đại lý, người duyệt và Sales, kiểm tra pending trước khi chuyển active. Lưu reviewed_by,
reviewed_at và moderation_reviews trong cùng transaction. Không yêu cầu Manager hay tuổi hồ sơ.
Nhắc chỉ gửi cho Manager role Dealer active cùng đại lý có email hợp lệ, xác định phía server.
Thiếu người nhận thì khóa nút và trả 422 nếu POST. Email chỉ dẫn đến danh sách pending của Manager.

## Kết quả kiểm thử
PASS php docs/figma/qa/competition-db-check.php, MySQL local toyota_testing, 23 bảng,
không cache config. Đã kiểm tra guard TestDatabase và bootstrap tránh migrate.

- PASS 35 test, 414 assertions trên PHP 8.5.11. Chạy lệnh sau trên MySQL testing.

```sh
php vendor/bin/phpunit --bootstrap docs/figma/qa/competition-test-bootstrap.php --do-not-cache-result tests/Feature/AccountRegistrationApprovalTest.php tests/Feature/AdminSalesManagementTest.php tests/Feature/SecurityAuditTest.php --filter 'AccountRegistrationApprovalTest|test_admin_write_rate_limit|test_all_existing_admin_and_sales_mutation_types|test_blocked_admin_cannot_manage_sales|test_admin_accounts_cannot_be_targets|test_forged_status_and_role|test_repeat_block_does_not_duplicate_history'
```

- Bao gồm đăng ký mới chưa có quản lý, chờ 45 ngày có quản lý, phân quyền và CSRF,
  chống giả trường, trạng thái đã xử lý, audit, duyệt lặp, quyết định của Manager
  trước request giữ model cũ, dashboard Sales và hồi quy Manager. Lần đầu ca đăng ký mới
  trả 302 khi đổi người dùng cùng session. Đã tách session test theo từng tài khoản và chạy lại.
- PASS Notification::fake và mailer array kiểm tra người nhận, nội dung link, không gửi thật.
  Sau test users và moderation_reviews đều 0 dòng.
- PASS npm.cmd run build, php -l, git diff --check. Chrome 1440px qua Playwright
  với HTML và JSON fixture tạo từ PHPUnit transaction, chặn request bên ngoài.
  Xác nhận trạng thái nút, modal đúng người, hủy không POST, xác nhận một POST có token,
  refresh, toast và mở lại modal sau refresh. Đã xem ảnh modal.

## Những lỗi còn tồn tại
Không phát hiện lỗi trong phạm vi kiểm thử. Chưa thử SMTP thật hay hai kết nối ghi đồng thời.
Chrome dùng phản hồi fixture. Các test HTTP Laravel chạy riêng trên MySQL cách ly.

## Task hoặc bước tiếp theo
Không tự duyệt hồ sơ, gửi mail thật, tạo quản lý, migrate hay deploy. Không sửa Task 01/02.
