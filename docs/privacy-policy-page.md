# Task 06 – Trang Bảo mật thông tin – 28/12/2026

## Mục tiêu
Mở trang công khai từ hai footer, dùng bố cục Thể lệ và partial chờ pháp chế.

## Trạng thái
DONE — hoàn thành phạm vi Task 06, chưa nghiệm thu đối chiếu Figma.

## Hiện trạng trước khi chỉnh sửa
Đã đọc AGENTS.md, phase-3b-full-rules.md và rules-header-refinement.md.
Footer competition và dealer-registration dùng privacy_url, có thể bị vô hiệu hóa.
Thể lệ dùng header competition và ẩn footer ở mobile theo CSS hiện có.
routes/web.php và config/dealer-registration.php có thay đổi từ các task trước.

## Các file source code liên quan
- `routes/web.php`, `app/Services/DealerSlugs.php`, `config/dealer-registration.php`
- `resources/views/components/competition/footer.blade.php`, `resources/views/components/dealer-registration/layout.blade.php`
- `resources/views/campaign/privacy.blade.php`, `resources/views/campaign/partials/privacy-content.blade.php`
- `resources/css/competition.css`, `resources/css/dealer-registration.css`
- `tests/Feature/PrivacyPolicyPageTest.php`, `tests/Feature/CampaignRulesTest.php`, `tests/Feature/PublicPrivacyTest.php`
- `docs/privacy-policy-page.md`

## Những thay đổi đã thực hiện
Thêm Route::view công khai campaign.privacy và partial đúng nội dung tạm.
Dùng layout Thể lệ với canonical theo URL hiện tại, header chung và không thêm menu.
Hai footer trỏ tới named route, bỏ cấu hình privacy_url cũ. Sửa CSS mobile
đang ẩn link trang chủ và footer Thể lệ, giữ nguyên đích và trạng thái các link khác.
Cập nhật allowlist route công khai và test footer thay cho kỳ vọng URL ngoài cũ.

## Quyết định kỹ thuật quan trọng
Theo đề xuất dùng /bao-mat-thong-tin. Khác với URL hai đoạn của Thể lệ,
đường dẫn này cần được dành riêng trong DealerSlugs. Kiểm tra chỉ đọc tại local
cho kết quả 0 đại lý trùng slug. Chưa kiểm tra production.

## Kết quả kiểm thử
PASS php docs/figma/qa/competition-db-check.php trên MySQL loopback toyota_testing.
Trước sửa, CampaignRulesTest, CompetitionHomepageTest và PublicPrivacyTest đạt 21 test, 1877 assertions.

Sau sửa, PASS 24 test, 1906 assertions với `php vendor/bin/phpunit --bootstrap docs/figma/qa/competition-test-bootstrap.php --do-not-cache-result tests/Feature/CampaignRulesTest.php tests/Feature/CompetitionHomepageTest.php tests/Feature/PublicPrivacyTest.php tests/Feature/PrivacyPolicyPageTest.php`.
Có một lần fixture ngẫu nhiên trùng biển trong PublicPrivacyTest dòng 140, sau đó
chạy lại nguyên bộ hai lần đều đạt. HTTP 200 khi là khách và khi đăng nhập.
PASS npm.cmd run build và git diff --check. Chrome Playwright với Laravel testing
và MySQL toyota_testing. Lần đầu không thể bấm tại 390px do CSS ẩn link.
Sau sửa, bấm từ trang chủ và Thể lệ ở 320, 390, 768, 1440 px đều đến đúng trang,
HTTP 200, đúng nội dung, không tràn ngang hoặc lỗi JS. Đã xem ảnh 390 và 1440 px.

## Những lỗi còn tồn tại
Không phát hiện lỗi thuộc phạm vi Task 06. Script node docs/figma/qa/rules-css-check.mjs
FAIL dòng 50 vì thiếu min-width 2ch ở số thứ tự Thể lệ. Đã tái hiện cùng assertion
trên CSS từ git show HEAD:resources/css/dealer-registration.css. Giữ nguyên phần này.
Chưa đối chiếu trực tiếp Figma. Không thay đổi các màn hình chuyên biệt vốn ẩn footer
như đăng ký thành công trên mobile.

## Task hoặc bước tiếp theo
Khi pháp chế duyệt, cập nhật resources/views/campaign/partials/privacy-content.blade.php.
Trước triển khai kiểm tra slug trên production và build assets. Không deploy trong task này.
