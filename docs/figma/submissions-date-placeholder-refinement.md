# Task 12 – Gợi ý chọn ngày trên trang Duyệt khách
## Mục tiêu
Hiển thị “Chọn ngày” khi cả hai mốc lọc ngày chưa có giá trị.
## Trạng thái
DONE
## Hiện trạng trước khi chỉnh sửa
Đã đọc phase-p06-admin-submissions.md. C02 hiển thị nhãn qua span, hai input ngày trong suốt. Khi thiếu cả hai mốc, implode trả chuỗi rỗng. Giữ nguyên thay đổi sẵn có ở các task khác.
## Các file source code liên quan
resources/views/admin/submissions/index.blade.php. Đối chiếu admin-submissions.css, admin-submissions.js, SubmissionReviewController và AdminSubmissionModerationTest.
## Những thay đổi đã thực hiện
Thêm “Chọn ngày” khi dateLabel trống trong Blade.
## Quyết định kỹ thuật quan trọng
Đặt gợi ý ở nhãn hiển thị. Không đổi giá trị input, CSS, JS hoặc logic lọc.
## Kết quả kiểm thử
PASS git diff --check. PHP Laravel HTTP Kernel GET /admin/submissions trên toyota_testing cách ly với guard CallAuditFreezeFixtures::assertLocal và admin fixture trong bộ nhớ. Chrome headless 1440px kiểm tra HTML của 5 phản hồi HTTP 200. Không truyền ngày và hai giá trị rỗng đều hiện “Chọn ngày”. Từng mốc và khoảng ngày hiện đúng 01/12/2026, 28/12/2026 và 01/12 – 28/12/2026. Đã xem screenshot thanh lọc.
## Những lỗi còn tồn tại
Không phát hiện lỗi trong phạm vi nhãn. Không đối chiếu Figma riêng hoặc kiểm tra thao tác lịch native vì chỉ đổi chữ theo yêu cầu.
## Task hoặc bước tiếp theo
Không cần build lại tài nguyên vì chỉ sửa Blade.
