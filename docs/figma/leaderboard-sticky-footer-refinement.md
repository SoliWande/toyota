# Sửa footer Bảng xếp hạng sát đáy viewport — 01/12/2026

## Mục tiêu
Footer /leaderboard nằm đáy viewport khi nội dung ngắn, sau nội dung khi trang dài; giữ nguyên thiết kế, spacing, header/footer và nghiệp vụ.

## Trạng thái
DONE — 01/12/2026. Tracking tạo trước khi sửa source; hoàn tất kiểm tra browser/ảnh trước và sau trong phạm vi footer.

## Hiện trạng trước khi chỉnh sửa
- Đọc AGENTS.md, context-recovery-2026-11-03.md, website-competition-leaderboard-sync.md, awards-sticky-footer-refinement.md và lookup-sticky-footer-refinement.md; đối chiếu routes, controller, Blade, CSS và QA fixture hiện tại. Git status ban đầu không có output; cập nhật bên dưới làm rõ chưa xác nhận được working tree sạch.
- Competition layout có prop stickyFooter mặc định false. CSS chung đã có flex column, min-height:100vh/100dvh, main flex:1 0 auto, header/footer flex-shrink:0. Awards/directory/dealer-profile bật prop; leaderboard chưa bật.
- Tracking Awards chủ động giữ leaderboard ngoài phạm vi. Task này mở rộng áp dụng cơ chế đã có cho leaderboard, không thay đổi kết luận lịch sử.
- Đọc lại Figma B02 Desktop 215:322, file yKmWQI6BYJ6dponEnidlsq qua get_design_context; giữ toàn bộ thông số thiết kế hiện hữu. Chưa kết luận khớp tuyệt đối Figma.

## Các file source code liên quan
- resources/views/leaderboard/index.blade.php: dự kiến chỉ bật stickyFooter.
- resources/views/components/competition/layout.blade.php và resources/css/competition.css: tái sử dụng, không cần sửa.
- routes/web.php, app/Http/Controllers/LeaderboardController.php: chỉ đọc, không đổi.

## Những thay đổi đã thực hiện
Tạo tracking; đang chuẩn bị đo browser trước/sau bằng fixture Blade hiện có, DB disabled.

## Quyết định kỹ thuật quan trọng
Tái sử dụng cơ chế layout chung qua prop của leaderboard; không thay mặc định chung để tránh đổi trang khác. Không thêm CSS, spacer hoặc fixed footer. Fixture chỉ render private HTML, không ghi database, không migrate/seed/feature test ghi dữ liệu.

## Kết quả kiểm thử
Chưa chạy; sẽ ghi kết quả mới và giới hạn bên dưới.

## Những lỗi còn tồn tại
Chưa xác minh browser desktop/mobile sau sửa.

## Task hoặc bước tiếp theo
Đo baseline, bật prop, render lại fixture, so geometry/screenshot ở nội dung ngắn/dài; cập nhật tracking.

## Cập nhật hoàn tất — 01/12/2026
- Source sửa duy nhất: `resources/views/leaderboard/index.blade.php`, thêm `:sticky-footer="true"` ở dòng 1. Tái sử dụng CSS/layout chung, không thay nội dung, spacing, header/footer, controller, database hoặc chức năng khác. Trang khác không đổi vì prop chỉ bật tại leaderboard.
- Đã đọc lại cả Figma Desktop 215:322 và Mobile 151:303. Không thay assets hoặc thông số thiết kế. Không tuyên bố nghiệm thu pixel-perfect toàn trang.
- `php docs/figma/qa/leaderboard-state-fixtures.php` trước/sau: PASS 6 trạng thái private Blade fixture, database driver disabled. Empty, one, two, design, long, page-two; không thêm route QA runtime hoặc dữ liệu database.
- `npm run build`: PASS, Vite 6.4.3, 90 modules. Build chạy trước baseline; thay đổi sau đó chỉ là prop Blade, không cần rebuild CSS/JS lần nữa.
- `node .laravel-tools/competition/leaderboard-footer-20261201.mjs before` và `after`: PASS 48 trường hợp mỗi lượt (6 trạng thái × 4 width 320/390/768/1440 × 2 height 844/1200). Chrome headless, assets/CSS/JS thật từ PHP static server `127.0.0.1:8771`, HTML render bằng Blade thật rồi fulfill trong Playwright; không phải kiểm thử HTTP controller/database thật.
- Footer bottom bằng document height (sai số <=1px), ít nhất bằng viewport height, sau main, position static. Kiểm tra cuộn tới cuối trang dài PASS. Không overflow ngang, lỗi JS/request/HTTP assets hoặc ảnh chưa tải được phát hiện.
- Geometry header/intro/standings/podium/full/empty giống trước sửa; computed style và chiều cao footer giữ nguyên. Empty ở height844: width390 footer bottom610.5 →844; width1440 bottom611.5 →844.
- Đã mở xem ảnh empty390 trước/sau, empty1440 sau, long1440 sau: nội dung giữ nguyên, footer đúng luồng.
- Bước chạy QA đầu tiên sau sửa có assertion FAIL do JSON baseline bỏ key undefined của section không tồn tại; đã sửa script QA so dữ liệu cùng dạng JSON, không đổi assertion geometry/source để che lỗi UI. Chạy lại đầy đủ PASS48.
- Evidence và ảnh riêng không đè lịch sử: `docs/figma/qa/artifacts/leaderboard-footer-20261201/{before,after}/`; script thử nghiệm ở `.laravel-tools/competition/leaderboard-footer-20261201.mjs`. Hai đường dẫn đều ignored theo convention QA, không thêm vào source triển khai.
- Giới hạn Git: `git status`/`git diff --check` không xác minh được vì môi trường báo dubious ownership, sau đó diff báo not a git repository; thử override theo lệnh vẫn bị chặn. Không đổi Git config. Vì vậy nhận định sạch ban đầu chưa có căn cứ; không coi diff check là PASS. Chỉ patch đúng dòng Blade đã đọc và tạo tracking riêng.
- Không chạy feature test có ghi DB vì thay đổi presentational một dòng; không kiểm thử thiết bị thật/dynamic browser bars hay luồng dữ liệu thật. Không còn lỗi footer trong ma trận đã kiểm tra; không có bước bắt buộc còn lại cho phạm vi này.
