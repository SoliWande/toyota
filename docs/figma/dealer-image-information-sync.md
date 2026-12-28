# Task 17 – Chuẩn hóa ảnh và thông tin đại lý

## Mục tiêu
Tải lên, xem trước và thay ảnh trong quản trị. Đồng bộ ảnh công khai, tên và tỉnh/thành theo Dealer. Hiển thị tổng số đại lý trên trang chủ.

## Trạng thái
DONE phạm vi Task 17 và kiểm thử chức năng cách ly – 2026-12-29. Xác minh trên production và đối chiếu trực tiếp với frame Figma chưa thực hiện.

## Hiện trạng trước khi chỉnh sửa
- Form quản trị riêng đã gửi trường `photo`, lưu `dealers.photo_path` trên disk `dealer_photos` qua `SalesAvatars`. Modal C04 đang dùng `FormData` nhưng thiếu trường ảnh và preview.
- B14 hiển thị icon, B15 đọc ảnh bằng route `dealers.photo`, Task 16 có route `dealers.share-image` và ảnh mặc định. D01 có fallback avatar quản lý theo mapping công khai đã duyệt riêng.
- Bảng xếp hạng lấy tên từ Dealer. Vinh danh công khai đọc snapshot tên; export lấy tên/mã từ Dealer nhưng thiếu tỉnh/thành. Trang chủ đếm active.
- Working tree có các thay đổi đang thực hiện từ Task 16 và các task khác. Đối chiếu source hiện tại trước khi chỉnh sửa các file chung.
- Tracking tham chiếu gồm C04 P03, B14/B15, Task 16, audit tỉnh/thành và local import. Biên bản import đã duyệt giữ nguyên cả năm nhãn tỉnh trong dry-run từng chờ quyết định. Task 17 giữ policy này và chỉ kiểm kê chênh lệch.

## Các file source code liên quan
- Quản trị ảnh gồm `Admin/DealerController.php`, `Admin/DealerRequest.php`, `SalesAvatars.php`, `ReadableAvatarImage.php`, các view `admin/dealers/{form,modals,photo}.blade.php` và `admin-dealers.{js,css}`. Giữ policy `DealerPolicy` hiện có.
- Ảnh công khai và Open Graph gồm `PublicDealerController.php`, `DealerSharingMetadata.php`, các view `competition/dealer-{directory,profile}.blade.php`, `dealer-registration/dealer-card.blade.php` và `dealers/registration/landing-content.blade.php`. Dùng route ảnh đã có của Task 16.
- Đồng bộ nội dung gồm `LandingPageController.php`, `RegisteredUserController.php`, `AwardHistoryController.php`, `LeaderboardService.php`, `MonthlyDealerScores.php`, `PublicAwardResults.php`, `CustomerListExport.php` và các view home, bảng xếp hạng, vinh danh, đăng ký.

## Những thay đổi đã thực hiện
Đã nối upload/preview vào modal C04 và form riêng, đồng bộ ảnh B14/B15/D01 và metadata, bổ sung tỉnh/thành từ Dealer vào các nơi còn thiếu, dùng tên hiện tại của Dealer cho vinh danh công khai và đếm toàn bộ đại lý ở trang chủ.

## Quyết định kỹ thuật quan trọng
- Giữ `photo`/`photo_path` và disk `dealer_photos`. Xác thực admin active, file raster JPG/PNG/WebP, định dạng thực, đuôi file, tối đa 5 MB và 4096 × 4096 px. Service hiện có mã hóa JPEG lại, cạnh dài tối đa 1200 px. Xóa ảnh cũ sau khi commit nếu không còn Dealer tham chiếu.
- B14, B15, quản trị và OG lấy URL ảnh qua cùng resolver Task 16. URL của ảnh thay thế có phiên bản mới để tải lại qua cache. Fallback dùng asset chương trình có sẵn, và endpoint công khai chỉ trả ảnh từ disk chuyên dụng. Quy tắc avatar quản lý đã duyệt của thẻ liên hệ D01 vẫn áp dụng khi không có ảnh đại lý. Avatar không đi vào B14, B15 hoặc OG.
- Vinh danh công khai tra tên và tỉnh/thành hiện tại theo `dealer_id`; tên snapshot là fallback nếu không còn tra được Dealer. Kỳ, điểm, hạng, mã snapshot và lịch sử kiểm toán giữ nguyên. Bảng xếp hạng bổ sung tỉnh vào dữ liệu đã lấy từ Dealer, cùng điều kiện và thứ tự hiện có. CSV thêm `Tỉnh/thành đại lý` cuối bảng để giữ vị trí 15 cột trước. Form đăng ký vẫn lọc các Dealer đủ điều kiện hiện hành.
- Tổng trang chủ lấy từ `Dealer::count()`. B14 và các luồng tham gia vẫn dùng điều kiện hiện hành. Không có migration, seed hoặc cập nhật dữ liệu đại lý thật. Kết luận triển khai mới thay mô tả UI vinh danh công khai chỉ dùng tên snapshot và C04 không có upload trong tracking trước.

## Kết quả kiểm thử
- Preflight PASS `TestDatabase::assertIsolated()` và `CallAuditFreezeFixtures::assertLocal()` trên MySQL loopback, database thực tế `toyota_testing`.
- Kiểm kê kết nối MySQL loopback `toyota` với `START TRANSACTION READ ONLY` và `ROLLBACK`. Có 88 đại lý active, 87 bản ghi khớp tên và tỉnh/thành theo `toyota_source_id` với snapshot đã duyệt. `DEV-TOYOTA` (ID 88, demo local) thiếu tỉnh, không có định danh Toyota để đối chiếu. Cả 12 snapshot tên vinh danh đã công bố có liên kết Dealer đều khớp trên local.
- So với danh mục 34 tỉnh/thành, bỏ tiền tố hành chính chỉ khi đối chiếu, có năm nhãn cũ đã được duyệt giữ nguyên trong tracking import. Kết quả này không đưa ra đề xuất chuyển tỉnh cho bất kỳ chi nhánh nào.

| Mã đại lý | Tên hiện tại | Nhãn tỉnh/thành đang dùng |
| --- | --- | --- |
| TMV-889 | Toyota Bình Dương | Bình Dương |
| TMV-1011 | Toyota Bình Phước | Bình Phước |
| TMV-987 | Toyota Huế | Thừa Thiên - Huế |
| TMV-567 | TOYOTA THUẬN AN | Bình Dương |
| TMV-623 | Toyota Vũng Tàu | Bà Rịa - Vũng Tàu |

- `npm.cmd run build` PASS, 91 modules.
- `php vendor/bin/pint --test` trên PHP đã chỉnh, `node --check resources/js/admin-dealers.js`, `git diff --check` và `php artisan route:list` cho hai route upload/công khai đều PASS.
- `node .laravel-tools/task17/browser.mjs` PASS trên Chrome với server HTTP loopback và MySQL testing đã xác minh. Tạo đại lý có ảnh PNG, xem trước bằng blob trước khi gửi, xác thực tệp sai trả 422, thay ảnh qua C04, xem trước trên form riêng, kiểm tra GET ảnh không đăng nhập (200, JPEG, `nosniff`). Ở 390 và 1440 px đã kiểm tra ảnh mới, ảnh mặc định, URL OG và kích thước từ file. Fixture trình duyệt đã được dọn khỏi database testing. Ảnh kiểm tra tại `.laravel-tools/task17/`.
- Bộ PHPUnit mở rộng gồm 18 lớp feature, 218 ca và 3.988 assertions trên `toyota_testing`. 212 ca PASS, 6 ca FAIL, 0 errors. Các ca Task 17 về upload, thay ảnh, tệp sai, quyền, ảnh mặc định, tên/tỉnh xuyên trang, đếm active + inactive, CSV và OG đều PASS. Đối chiếu nguyên nhân sáu lỗi ở mục dưới.
- Chạy lại PHPUnit bằng `--filter` cho các ca Task 17 trong DealerProfile, CompetitionDealer, DealerSharingMetadata, DealerManagement, DealerManagerIntroduction, LandingPage, CompetitionAwards, CustomerListExport và LeaderboardService. PASS 15/15, 428 assertions.

## Những lỗi còn tồn tại
- Không mở được frame Figma B14/B15 qua kết nối hiện tại. Đã đối chiếu ảnh fixture thật với mô tả C04/B14/B15, kiểm tra hồi quy bố cục 390/1440. Chưa nghiệm thu trực tiếp với frame, crawler Facebook/Zalo thực hoặc cấu hình production.
- Sáu lỗi suite mở rộng nằm ở biểu đồ mốc tháng, hạng tháng C04 và các assertion đếm query của hồ sơ B15, B14, leaderboard và trang chủ. Bản `HEAD c8da3e9` tái hiện biểu đồ, hạng tháng và query trang chủ (6 so với 5). Bản kiểm chứng `HEAD` cộng model, migration và footer ProgramSettings đã có trước task tái hiện đủ sáu lỗi với cùng kết quả, dùng thư mục compile Blade riêng. Log trong `.laravel-tools/task17/baseline-program-suite.log`. Task 17 giữ nguyên quy tắc tính tháng, điểm và footer.

## Task hoặc bước tiếp theo
Khi được phép đưa lên môi trường đích, đưa cả route/component Open Graph của Task 16 nếu môi trường đó chưa có, build asset và làm mới cache theo quy trình release hiện có. Task 17 không thêm migration hoặc yêu cầu `storage:link`. Cần giữ disk `storage/app/private/dealer-photos` qua các bản release, cấp quyền đọc/ghi cho PHP, giữ `DEALER_PUBLIC_BASE_URL` là URL HTTPS chính thức và kiểm tra giới hạn request của PHP/web server đủ cho tệp 5 MB cộng dữ liệu multipart.

```sh
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Sau release, GET URL ảnh từ OG trên hai đại lý và thử preview trong Facebook/Zalo. Chưa deploy production.
