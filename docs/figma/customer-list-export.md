# Task 13 – Xuất danh sách khách hàng C02
## Mục tiêu
Xuất đủ 15 cột theo bộ lọc, không giới hạn trang, bảo vệ dữ liệu cá nhân và chỉ cho Admin được phép.
## Trạng thái
DONE trong phạm vi Task 13, chưa deploy.
## Hiện trạng trước khi chỉnh sửa
Ngày 28/12/2026, đối chiếu phase-p04-admin-sales.md, phase-p06-admin-submissions.md và submissions-date-placeholder-refinement.md. Nút C05 sc-export disabled, không endpoint, thư viện hoặc định dạng xuất nhân viên trong source. C02 có bộ lọc GET, 20 dòng/trang và 5 tab. Giữ thay đổi C02 “Chọn ngày” và các task trước.
## Các file source code liên quan
routes/web.php, SubmissionReviewController, SubmissionQueueRequest, AdminSubmissionQueue, CustomerSubmissionPolicy, CustomerSubmission, SalesCustomerList, admin/submissions/index.blade.php, admin-submissions.css, admin-sales.css và tests/Feature/AdminSubmissionQueueTest.php.
## Những thay đổi đã thực hiện
Đã đối chiếu schema, quan hệ, quyền và nhãn C02.
Đã thêm GET admin/submissions/export tại routes/web.php, phương thức export của app/Http/Controllers/Admin/SubmissionReviewController.php và app/Policies/CustomerSubmissionPolicy.php. Dùng chung truy vấn và hàm che dữ liệu ở app/Services/AdminSubmissionQueue.php, xuất bằng app/Services/CustomerListExport.php. Giao diện tại resources/views/admin/submissions/index.blade.php, resources/css/admin-submissions.css và resources/js/admin-submissions.js. Test tại tests/Feature/CustomerListExportTest.php và tests/Feature/AdminSubmissionModerationTest.php.
## Quyết định kỹ thuật quan trọng
Dùng nút secondary, icon C05 và CSV UTF-8 BOM qua streamDownload, không bổ sung thư viện. Trạng thái theo tab C02. Giữ che SĐT, biển số, chỉ dùng link Facebook chuẩn hóa có ở chi tiết Admin. Không đưa ghi chú, địa chỉ hoặc audit vào file.
Khi mở C02 không kèm điều kiện, xuất mọi trạng thái dù tab mặc định trên màn hình là chờ xác minh. Với bộ lọc đã áp dụng dùng trạng thái và workflow của danh sách. Bỏ page và selected, cập nhật q đang nhập. Đọc 250 dòng mỗi lô theo submitted_at và id, dùng projection hiện có cho group và supplement. Không lưu file trên server. Ngăn công thức bằng cách thay ký tự xuống dòng và tab, thêm dấu nháy đơn cho ô có tiền tố công thức kể cả sau khoảng trắng.
15 cột theo yêu cầu, từ customer_submissions và quan hệ dealer, sales, reviewer. Nguồn sales không phân biệt được nhập tay với link nên ghi Sales. QR không có nhân viên giới thiệu. Tên file và hai mốc submitted_at, reviewed_at theo giờ VN.
## Kết quả kiểm thử
PHP 8.5.11, APP_ENV=testing, MySQL 127.0.0.1 toyota_testing đã xác nhận qua CallAuditFreezeFixtures::assertLocal và TestDatabase. Chạy php vendor/bin/phpunit --colors=never --do-not-cache-result với CustomerListExportTest PASS 4/4, 73 assertions. Khi chạy cùng AdminSubmissionQueueTest, AdminSubmissionModerationTest và AdminSubmissionInlineTest, lượt đầu 52/55 ca qua. Ba ca cũ dùng ngày UTC để so với màn hình giờ VN. Đã đổi fixture kiểm tra đúng 17:00 UTC tương ứng 00:00 VN, kiểm tra cùng kết quả CSV và chi tiết. Không đổi thời gian hay điều kiện lọc runtime.
Lượt hai cùng bốn bộ test PASS 55/55, 471 assertions. Đã kiểm tra BOM, escape, dữ liệu trống, tất cả trạng thái, trường thiếu, lọc, quyền, 251 dòng cùng timestamp qua hai lô và nhiều trang. PASS npm.cmd run build, git diff --check, php -l controller/routes/test, Pint --test service xuất, AdminSubmissionQueue, policy và test xuất. Chrome 1440px trên HTML từ Laravel HTTP Kernel môi trường test, xem screenshot thanh công cụ và kiểm tra href trong 5 trường hợp ngày, nhập/xóa q có dấu và ký tự đặc biệt. Kiểm tra nội dung tải qua PHPUnit.
## Những lỗi còn tồn tại
Không có lỗi trong các ca đã kiểm tra. Chưa mở file bằng Excel desktop hay đối chiếu trực tiếp Figma. C05 vẫn chưa có chức năng xuất nhân viên, ngoài phạm vi Task 13.
## Task hoặc bước tiếp theo
Khi deploy cần build tài nguyên và cập nhật cache route, view. Không cần migrate, seed hay thư viện mới.
