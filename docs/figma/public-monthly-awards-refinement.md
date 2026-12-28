# Task 15 – Vinh danh công khai theo tháng

## Mục tiêu
Trang Vinh danh công khai chỉ hiển thị kỳ tháng đã công bố, kể cả khi mở URL lọc tuần cũ.

## Trạng thái
IN PROGRESS

## Hiện trạng trước khi chỉnh sửa
Ngày 28/12/2026, đối chiếu website-competition-awards-sync.md, c07-create-monthly-award.md, routes, controller, service, Blade, CSS và test. B03 hiện có ba tab Tất cả, Tuần, Tháng. Query lọc theo period_type và phân trang 12 kỳ, không có form tháng/năm riêng. Chi tiết và thẻ vinh danh ở trang chủ dùng chung service. Các thay đổi trước có sẵn trong working tree.

## Các file source code liên quan
PublicAwardResults, AwardHistoryController, Blade Vinh danh công khai, admin/awards/show.blade.php, competition.css và test Awards.

## Những thay đổi đã thực hiện
Thêm điều kiện monthly trong PublicAwardResults cho danh sách, chi tiết và thẻ vinh danh trang chủ. Bỏ hai nút Tất cả và Tuần, bỏ period_type khỏi URL phát sinh, thu nút Tháng theo nội dung và dùng toàn chiều rộng cho trạng thái rỗng. Ẩn liên kết công khai trên chi tiết tuần của Admin vì URL đích nay trả 404. Kết quả và snapshot nội bộ vẫn hiển thị.

## Quyết định kỹ thuật quan trọng
Giới hạn ở truy vấn công khai để trang chủ và chi tiết dùng cùng điều kiện. URL lọc tuần cũ dùng cùng trang lịch sử tháng, chi tiết tuần trả 404. Giữ 12 kỳ/trang và các mục chọn tháng/năm hiện hữu. Admin vẫn mở lịch sử tuần. Task 15 thay phạm vi public weekly/monthly/all trong tracking B03. Không sửa điều kiện công bố, query xếp hạng hoặc bảng dữ liệu.

## Kết quả kiểm thử
Xác minh APP_ENV=testing, MySQL 127.0.0.1 toyota_testing qua CallAuditFreezeFixtures::assertLocal và SELECT DATABASE(). Chạy php vendor/bin/phpunit --colors=never --do-not-cache-result với CompetitionAwardsTest, AwardWorkflowTest, PublicPrivacyTest và CompetitionHomepageTest. PASS 32/32 ca, 1986 assertions, bao gồm danh sách đủ kỳ/trống, URL tuần cũ, phân trang, bảo mật, kỳ tuần nội bộ và snapshot không đổi. Ngưỡng truy vấn của test B03 có thêm một SELECT settings từ Task 14, không phát sinh truy vấn N+1.
PASS npm.cmd run build, Pint --test cho hai file PHP backend và hai test Awards, git diff --check. Chrome headless 1440px và 390px với HTML từ Laravel HTTP Kernel và fixture trong DB test. Đã xem screenshot có kỳ và rỗng. Các URL mới và cũ đều có đúng một nút Tháng, panel rỗng rộng toàn bộ, nội dung không tràn ngang.
PASS 2/2 test PublicLeaderboardTest, 14 assertions, với bộ lọc test_month_and_legacy_week_urls_use_monthly_submitted_at_not_reviewed_at và test_top_three_stay_visible_and_ranks_are_global_on_later_pages.

## Những lỗi còn tồn tại
Chưa đối chiếu trực tiếp Figma. Tracking B03 ghi không có frame riêng cho bộ lọc và empty state.

## Task hoặc bước tiếp theo
Build lại frontend theo quy trình phát hành. Chưa deploy production.
