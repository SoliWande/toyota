# Upgrade 28/12/2026 – Task 05 – Validation hồ sơ khách hàng

## Mục tiêu
Kiểm tra biển số và Facebook trước khi ghi hồ sơ QR, Sales, chỉnh sửa và bổ sung.

## Trạng thái
DONE — hoàn thành phạm vi validation ngày 28/12/2026. Bộ hồi quy rộng còn 5 lỗi có từ trước.

## Hiện trạng trước khi chỉnh sửa
Đã đọc AGENTS, Task 04, facebook-share-link-refinement.md, d02-d06-registration-flow-sync.md,
phase-2c-1-integration.md và phase-p07-admin-submission-actions.md. Lưu mốc 48 file
thay đổi sẵn. Regex cũ chấp nhận chữ bất kỳ và QR/Admin xóa dấu trước khi kiểm tra.
Không có enum biển đặc biệt. Truy vấn chỉ đọc theo mẫu ẩn danh ở MySQL local cho thấy
hai biển dạng 2 số + chữ + 5 số và sáu mã dạng AAAA-A#A-###. Không suy diễn mã thử
nghiệm thành biển hợp lệ. Facebook cũ cho tên ngắn, mobile/mbasic và lưu thiếu scheme.

## Các file source code liên quan
DealerRegistrationController/FinalController, RegistrationSupplementController,
Sales SubmissionController và SubmissionRequest, Admin UpdateSubmissionRequest,
ReviewSubmissionRequest, UpdateCustomerSubmission, CustomerSubmission, SubmissionIntake,
FacebookUrlNormalizer, Blade, JS và test đăng ký liên quan.

## Những thay đổi đã thực hiện
Rà routes, authorization, duplicate, upload, lưu nháp và kiểm tra trước sửa.
QR và Sales kiểm tra trước khi lưu hoặc tải ảnh. Admin kiểm tra biển khi sửa và
Facebook khi bổ sung để xác minh QR. Luồng bổ sung của khách dùng cùng rule URL.
Endpoint cũ không thu hai trường này vẫn cho bỏ qua và chặn gửi trường ngoài form.
Giữ dữ liệu khi lỗi, hiển thị dưới trường nhập và không thay CSS, layout hay schema.

Danh sách file thay đổi tính riêng Task 05

- `app/Rules/` — CustomerLicensePlate.php, CustomerFacebookProfile.php
- `app/Http/Controllers/` — DealerRegistrationFinalController.php, RegistrationSupplementController.php
- `app/Http/Requests/` — DealerRegistrationRequest.php, Sales/SubmissionRequest.php, Admin/ReviewSubmissionRequest.php, Admin/UpdateSubmissionRequest.php
- `resources/js/` — registration-validation.js, dealer-registration.js, admin-submissions.js, staff-pages.js, submission-inline.js
- `resources/views/` — components/submission-review-form.blade.php, dealers/registration/step-two-content.blade.php
- `tests/Unit/` — CustomerRegistrationRulesTest.php
- `tests/Feature/` — AdminSubmissionInlineTest.php, CustomerSubmissionTest.php, DealerLandingRegistrationTest.php, DealerRegistrationFinalTest.php, DealerRegistrationStepTwoValidationTest.php, RegistrationLookupStatesTest.php, StaffRegistrationNotificationTest.php
- `docs/figma/qa/` — frontend-check.mjs, step-two-validation-check.mjs, supplement-validation-check.mjs
- `docs/customer-registration-validation.md` — tracking này

## Quyết định kỹ thuật quan trọng
Kiểm tra chuỗi trước khi chuẩn hóa. Giữ khóa đối chiếu cũ và tra cứu lịch sử.
Giới hạn URL mới áp dụng cho đầu vào hồ sơ, giữ normalizer cũ dùng đọc và so khớp.
Giữ share token theo Task 04, không gọi mạng. Không đổi đăng ký tài khoản nhân viên.
Biển bắt đầu bằng hai chữ số với chữ số đầu khác 0, sau đó là một chữ cái hoặc
một trong LD, DA, KT, HC, CD, RM, MK, TD và 4 hoặc 5 số. Đây là lựa chọn tương thích
khi dự án chưa có danh mục chính thức. Không xác minh mã tỉnh hoặc biển được cấp,
không hỗ trợ cấu trúc quân sự, ngoại giao khác mẫu. QR/Admin dùng khóa rút gọn cũ,
Sales viết hoa và giữ dấu hợp lệ. Việc so trùng vẫn dùng SubmissionIntake::plate.
URL chỉ nhận HTTP(S) với facebook.com hoặc www, web, m. Tự thêm HTTPS nếu thiếu.
Username cần 5 chữ hoặc số ngoài dấu chấm, profile.php cần đúng một id nguyên dương.
Loại userinfo, host giả và đường dẫn chức năng đã biết. Giữ /share/{token} đơn,
không nhận share/p/... và không xác minh được đích hay chủ sở hữu qua cú pháp.
Quy tắc mới thay thế tiêu chí đầu vào cũ trong tracking đăng ký và share nêu trên.
Không thay đổi cách đọc, duyệt, tính điểm hoặc chạy cập nhật hàng loạt hồ sơ cũ.

## Kết quả kiểm thử
PASS php docs/figma/qa/competition-db-check.php, MySQL loopback toyota_testing, 23 bảng.
Trước sửa chạy 101 test ở AdminSubmissionInlineTest, DealerLandingRegistrationTest,
SubmissionDuplicateTest, LandingPageTest, RegistrationBusinessIntegrationTest. Có 5 lỗi cũ.

Ngày 28/12/2026, PHP 8.5.11, PHPUnit 12.5.40, MAIL_MAILER=array, CACHE_DRIVER=array.
Chạy `php vendor/bin/phpunit --bootstrap docs/figma/qa/competition-test-bootstrap.php --do-not-cache-result`
với các nhóm sau trong DB test cách ly.

- PASS 94 test, 361 assertions với bộ lọc `CustomerRegistrationRulesTest|invalid_customer_identity|invalid_identity_never|sales_normalizes_valid|admin_cannot_submit|invalid_supplement_preserves|field_validation_retains|admin_can_supply_a_valid_qr_profile|plate spoof` trên 6 file liên quan. Bao gồm bypass JS, sửa và gửi lại, dữ liệu cũ, ảnh và trùng hồ sơ.
- Hồi quy Task 01–05 có 455/460 test đạt, 3659 assertions, 5 lỗi trùng mốc trước sửa. Các lớp đã chạy gồm StaffRegistrationNotificationTest, AuthenticationTest, AccountRegistrationApprovalTest, AccountStatusPresentationTest, CustomerSubmissionTest, DealerRegistrationStepTwoValidationTest, DealerRegistrationFinalTest, RegistrationLookupStatesTest, FacebookProfileUrlTest, CustomerRegistrationRulesTest, DealerRegistrationSuccessPresentationTest, RegistrationLookupResultPanelTest, DealerRegistrationDraftTest, RegistrationLookupTest, AdminSubmissionInlineTest, DealerLandingRegistrationTest, SubmissionDuplicateTest, LandingPageTest, RegistrationBusinessIntegrationTest.
- PASS RegistrationGroupFirstBrowserTest, 1 test với 13 assertions, Chrome QR và tra cứu ở 1440 và 390 px. Đã xem ảnh lỗi cả hai kích thước.
- PASS fixture HTML Sales từ Laravel trong transaction test, Chrome 1440, 768, 390, 320 px. Lỗi dưới input, sửa lại hợp lệ và không tràn ngang. Không gửi POST từ fixture trình duyệt.
- PASS `npm.cmd run build`, `php -l` các file PHP thay đổi, `git diff --check`.
- PASS `node docs/figma/qa/<tên>.mjs` với frontend-check, step-two-validation-check, supplement-validation-check, lookup-validation-check.
- Sau test, customer_submissions và moderation_reviews trong toyota_testing đều có 0 dòng.

## Những lỗi còn tồn tại
Hai test DealerLandingRegistrationTest dòng 164, 220 tìm chuỗi “Khách tự đăng ký qua QR”.
LandingPageTest dòng 126 đếm 6 truy vấn so với 5. RegistrationBusinessIntegrationTest
dòng 312 lỗi kiểm tra ODO 0 và 25000. Tái hiện cả 5 trước khi sửa nên giữ nguyên,
ưu tiên kết quả chạy hiện tại so với báo cáo phase-2c-1-integration.md.
Chưa đối chiếu trực tiếp frame Figma, chưa nghiệm thu khớp từng pixel.

## Task hoặc bước tiếp theo
Tách 5 lỗi nền để điều tra riêng. Không chạy migration, không gửi mail thật, không deploy.
