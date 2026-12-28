# Task 10 – Tạo kỳ vinh danh tháng C07

## Mục tiêu
Tạo kỳ tháng từ trang quản trị, giữ nguyên quy trình kiểm tra và công bố V1.
## Trạng thái
DONE — phạm vi chức năng Task 10 và kiểm tra Chrome desktop.
## Hiện trạng trước khi chỉnh sửa
Ngày 28/12/2026, POST đã có nhưng hỗ trợ cả tuần, nhận title và chuyển tới preview. Blade thiếu form và trạng thái rỗng. Task này thay giới hạn chỉ đọc ở phase-p10a-admin-awards.md cho thao tác tạo nháp. Giữ phase-p09-final.md và vietnam-ranking-timezone.md. Thay đổi hero và tracking lỗi 500 đã có từ trước.
## Các file source code liên quan
app/Actions/CreateAwardDraft.php, app/Http/Requests/Admin/AwardDraftRequest.php, app/Http/Controllers/Admin/AwardController.php, resources/views/admin/awards/index.blade.php, resources/css/admin-awards.css, resources/js/admin-awards.js, tests/Feature/AwardWorkflowTest.php và tests/Feature/V1WorkflowTest.php.
## Những thay đổi đã thực hiện
Đã đối chiếu route, policy, action, unique index, kiểm tra công bố, component admin và test hiện có.
Đã thêm nút ở tiêu đề và modal chọn tháng, năm, trạng thái rỗng, chống gửi lặp và toast. POST chỉ chấp nhận monthly, giữ tương thích period_date, sinh title từ tháng VN và chuyển về selected. Kỳ đã có được mở lại nguyên trạng. Cập nhật test workflow để tạo tuần qua fixture lịch sử và kiểm tra chặn tạo tuần qua HTTP.
## Quyết định kỹ thuật quan trọng
Dùng modal, button và toast chung. Giữ khóa duy nhất và kiểm tra kỳ cũ, dùng tháng Việt Nam. Không thêm scheduler hoặc migration.
## Kết quả kiểm thử
Đã xác minh TestDatabase::assertIsolated(), APP_ENV=testing, MySQL 127.0.0.1, DATABASE()=toyota_testing, cache riêng. Tạo schema test trống trên local, php artisan migrate --no-interaction PASS. Không seed. npm.cmd run build và git diff --check PASS.
Lượt đầu php vendor/bin/phpunit --no-progress --colors=never --do-not-cache-result với tests/Feature/{AwardWorkflowTest,V1WorkflowTest,AwardPublicationFinalTest}.php có 40/43 ca qua. Sửa fixture tuần theo mốc hồ sơ tháng 10, cung cấp playwright-core có sẵn trong .laravel-tools/browser cho đường dẫn visual-qa của bộ kiểm tra cũ. Đang kiểm tra lại.
Cập nhật 28/12/2026, lượt hai cùng lệnh PASS 43/43, 461 assertions. Bao gồm tạo kỳ đầu tiên, từ chối tuần, chống trùng, quyền, chặn công bố trước 00:00 VN, kiểm tra bổ sung, công bố và bảo toàn snapshot. Chrome headless qua Playwright và tests/Fixtures/p09_publication_ui_router.php trên 127.0.0.1:18978 với MySQL test. Kiểm tra riêng modal tại 1440×900, xem screenshot rỗng, modal và kỳ tháng 12/2026. Hủy, bấm đúp chỉ gửi một POST, toast, selected và khóa công bố PASS. Đã đưa toast lên trên để không che nút gọi, build lại và chạy lại ca Chrome PASS. Sau dọn fixture, awards và users trong DB test đều 0.

## Những lỗi còn tồn tại
Không thấy lỗi chức năng trong các ca đã chạy. Không có frame Figma riêng để đối chiếu modal, không nghiệm thu Figma hoặc mobile. Pint --test báo quy tắc format cũ của AwardController, đối chiếu HEAD cũng có, không format lại phần ngoài task.
## Task hoặc bước tiếp theo
Deploy source và public/build từ npm ci và npm run build, cập nhật cache Blade bằng php artisan view:cache. Không migrate, seed, scheduler hoặc chỉnh DB production. Chưa deploy.
