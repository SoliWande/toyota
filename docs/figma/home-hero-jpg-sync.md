# Đổi ảnh hero trang chủ ngày 28/12/2026

## Mục tiêu
Dùng hai JPG được cung cấp và giữ bánh xe trên màn hình rộng.
## Trạng thái
BLOCKED — đã sửa source, còn thiếu kiểm thử tích hợp và xác minh trên trình duyệt.
## Hiện trạng trước khi chỉnh sửa
Hai JPG có sẵn chưa được Git theo dõi trong public/competition. Trang chủ dùng PNG căn giữa.
## Các file source code liên quan
resources/views/competition/home.blade.php, resources/css/competition.css, tests/Feature/CompetitionHomepageTest.php
## Những thay đổi đã thực hiện
Đã đổi liên kết trong picture và test từ PNG sang JPG. CSS desktop dùng object-position: right bottom, mobile giữ center.
## Quyết định kỹ thuật quan trọng
Giữ mốc 767px và căn giữa mobile. Hero đăng ký đại lý dùng bộ ảnh riêng.
## Kết quả kiểm thử
PHP getimagesize xác nhận JPEG desktop 3358×1249 và mobile 1170×2340.
PASS npm.cmd run build, git diff --check, php -l tests/Feature/CompetitionHomepageTest.php. CSS build có cả hai quy tắc.
Đã xem mô phỏng bằng System.Drawing với ảnh thật tại 2560×680 và 390×780. Bánh xe nằm trọn trong khung rộng. Đây là mô phỏng vùng cắt ảnh, chưa kiểm tra lớp chữ và nút trên trang.
FAIL php vendor/bin/phpunit --do-not-cache-result --filter test_home_has_b01_sections tests/Feature/CompetitionHomepageTest.php với cache cấu hình riêng, DB_HOST=127.0.0.1 và guard testing trong phpunit.xml cùng TestDatabase. MySQL báo 1049 thiếu toyota_testing trước assertion.
## Những lỗi còn tồn tại
Chrome headless lỗi GPU và hết thời gian khi thử lại, chưa có screenshot trang thật. Không đối chiếu Figma vì yêu cầu chỉ định trực tiếp ảnh và cách căn.
## Task hoặc bước tiếp theo
Chạy lại test khi có DB test cách ly và kiểm tra trang chủ trên trình duyệt. Đưa cả hai JPG chưa được Git theo dõi vào bản phát hành.
