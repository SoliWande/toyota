# Task 14 – Cấu hình chương trình

## Mục tiêu
Admin quản lý thời gian, giải thưởng và hotline chung. Trang công khai chỉ render trường có giá trị.

## Trạng thái
DONE trong phạm vi cấu hình và kiểm thử Task 14.

## Hiện trạng trước khi chỉnh sửa
Ngày 28/12/2026 đã đọc AGENTS.md, đối chiếu phase-3b-full-rules.md, website-competition-desktop-mobile-sync.md, source và các test liên quan. Các task trước có thay đổi đang chờ trong working tree. Chưa có bảng settings. Trang chủ đọc ngày từ env và có placeholder giải, ngày và FAQ. Thể lệ render ngày và số liên hệ mẫu. Hai mẫu footer dùng hotline env hoặc số giả. Các trang sự kiện HTML độc lập trong public có giờ và liên hệ theo sự kiện riêng.

## Các file source code liên quan
Backend gồm routes/web.php, ProgramSettingsController, UpdateProgramSettingsRequest, ProgramSetting và migration 2026_12_28_000001_create_program_settings_table.php. Giao diện gồm admin/program-settings/edit.blade.php, layout, sidebar, toast và admin.css. Công khai gồm CampaignRulesController, Blade trang chủ và Thể lệ, hai footer, component hotline, hai file resources/content và CSS tương ứng. Bỏ các khóa hiển thị cũ trong config/dealer-registration.php. Các test nằm trong tests/Feature/ProgramSettingsTest.php, CampaignRulesTest.php, CompetitionHomepageTest.php và RegistrationLookupResultPanelTest.php.

## Những thay đổi đã thực hiện
Đã xác định nguồn và các vị trí hiển thị cần chuyển sang DB.
Thêm mục Cấu hình chương trình trên Admin với quyền tài khoản hoạt động, nhập ngày giờ, xác thực và toast. Upsert tại id 1, lưu starts_at và ends_at theo UTC, prize_details và hotline đều nullable. Trang chủ, FAQ, Thể lệ và footer đọc chung bản ghi. Ẩn các mục và mục lục tương ứng khi thiếu dữ liệu. Bố cục trang chủ dãn theo số thẻ thực tế. Hotline hiện trên mobile khi có số.

## Quyết định kỹ thuật quan trọng
Lưu một bản ghi nullable. Giờ nhập và hiển thị theo Việt Nam. Dùng chung kết quả đọc trong một HTTP request. Request kế tiếp lấy giá trị mới trực tiếp từ database. Giải thưởng là văn bản thuần, giữ xuống dòng. Cho phép chỉ nhập một mốc thời gian. Hotline chuẩn hóa thành số nội địa hoặc số tổng đài hợp lệ. Thể lệ giữ copy các mục ngoài phạm vi Task 14 và giữ noindex, no-store. Kết quả mới thay các kết luận hiển thị placeholder, ngày mẫu và số hotline mẫu của P03B và bản đồng bộ B01. Giữ hotline đại lý và hotline sự kiện riêng theo nguồn hiện có.

## Kết quả kiểm thử
Xác minh APP_ENV=testing, MySQL 127.0.0.1, SELECT DATABASE() là toyota_testing, đúng CallAuditFreezeFixtures::assertLocal. php artisan migrate --no-interaction PASS trên DB cách ly. php vendor/bin/phpunit --colors=never --do-not-cache-result với ProgramSettingsTest, CampaignRulesTest, CompetitionHomepageTest, PrivacyPolicyPageTest, AdminShellTest và RegistrationLookupResultPanelTest đạt 38/38 ca, 610 assertions. Bao gồm cấu hình trống, đủ, từng phần, xóa, quyền, thất bại giả lập khi ghi DB, kiểm tra hotline đại lý và hành vi consent. Lượt trung gian test render panel cần fixture settings cho footer để giữ kiểm tra zero-query riêng của panel. Test HTTP kiểm tra truy vấn đọc settings thật và tách khỏi dữ liệu khách.
npm.cmd run build, Pint --test trên các file PHP mới và cập nhật test, git diff --check PASS. Chrome headless với HTML từ Laravel HTTP Kernel và fixture DB cách ly tại 1440px và 390px. Đã xem screenshot form Admin và trang công khai, kiểm tra 2/3/4 thẻ trang chủ, ngày giờ VN, giải thưởng có dấu, hotline ẩn/hiện và mục lục Thể lệ. Browser dùng fixture từ Laravel. Thao tác ghi và toast đã kiểm tra bằng PHPUnit.

## Những lỗi còn tồn tại
Không thấy lỗi trong các ca trên. Form dùng component Admin hiện có. Chưa có frame Figma riêng để so trực tiếp.

## Task hoặc bước tiếp theo
Khi triển khai, chạy php artisan migrate --force, build assets và làm mới cache route, config và view. Bảng khởi tạo trống. Nhập lại thông tin chính thức trong Admin nếu môi trường từng đặt giá trị bằng biến môi trường cũ. Chưa deploy production.
