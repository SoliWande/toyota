# Task 08 – Chuẩn bị cleanup demo và bảo mật tài khoản production

## Mục tiêu

Chuẩn bị báo cáo theo ID, phân biệt dữ liệu demo có bằng chứng sở hữu và ứng viên cần đối chiếu. Rà việc dùng mật khẩu seeder, bảo vệ quyền đăng nhập Admin và bàn giao quy trình backup, áp dụng, thu hồi truy cập và rollback.

## Trạng thái

DONE — hoàn tất chuẩn bị, kiểm thử cách ly và bàn giao quy trình. Audit, backup, rotate và cleanup production chờ người vận hành có quyền.

## Hiện trạng trước khi chỉnh sửa

Working tree sạch. Đã đọc tracking cleanup, reset toàn hệ thống và quản trị mật khẩu local. Đã đối chiếu command cleanup, DemoCleanup, DemoDataGuard, luồng seeder và auth. Cleanup hiện mặc định chỉ đọc, chỉ xóa tập manifest đã xác thực khi plan và backup đã được xác nhận. Phiên/token bên ngoài manifest và dữ liệu liên quan làm cleanup dừng. CLI mặc định báo số lượng đã lược ID. Các seeder dev và Phase 2A có guard môi trường. Realistic Demo cần bật cờ và xác nhận tương tác trên môi trường dành cho demo. Chưa kiểm tra dữ liệu production.

## Các file source code liên quan

- Thay đổi `app/Console/Commands/CleanupToyotaDemo.php`, `app/Services/{DemoAccountAudit,DemoDataGuard}.php` và `tests/Feature/DemoCleanupTest.php`.
- Cập nhật `app/Services/DemoSubmissionScope.php` và `app/Http/Controllers/PublicDealerController.php` cho hậu kiểm xếp hạng sau retirement.
- Đọc đối chiếu `DemoCleanup`, `DemoCleanupBackup`, `ToyotaRealisticDemo`, seeders, scheduler, routes và luồng đổi mật khẩu, reset, remember-me, Sanctum và session.

## Những thay đổi đã thực hiện

- Thêm `--details` cho dry-run. Báo ID, vai trò, trạng thái, lý do và số lượng cho account/hồ sơ/review đã xác minh và mục cần rà soát. Báo Admin active còn lại để người vận hành xác nhận danh tính và đăng nhập.
- Thêm `--check-seeder-passwords` để tùy chọn đối chiếu với giá trị seeder trong Laravel config qua `Hash::check`. Chỉ báo nhãn nguồn khớp hoặc thiếu và tổng số đã đối chiếu. Không in tên đầy đủ, email, mật khẩu, hash mật khẩu, phiên, token hoặc nội dung hồ sơ. Dry-run thường vẫn lược ID.
- Bổ sung dấu hiệu nguồn cho Development Demo Admin và tài khoản/hồ sơ Phase 2A. Chỉ dùng tên có nhãn demo/test để báo ứng viên. Dấu hiệu này không tạo danh sách xóa.
- D01 lấy danh sách loại trừ demo qua `DemoSubmissionScope` trước khi đọc điểm. Ở chế độ retired, scope xác thực biên nhận retirement cùng guard hiện hành; truy vấn D01 tiếp tục tính số hồ sơ đã duyệt trên dữ liệu thật mà không cần đọc manifest cũ. Đây là cập nhật phần D01 của contract retirement trong `docs/toyota-demo-cleanup-production-readiness.md`.

## Quyết định kỹ thuật quan trọng

- `details.verified` có nghĩa đã qua kiểm tra manifest. Việc xóa còn phụ thuộc `eligible`, kiểm tra liên kết, plan, backup, restore và xác nhận người vận hành. `details.review_only` phải được giữ lại khi chạy command. Kết quả trùng mật khẩu tạo việc cần xử lý về quyền truy cập, không xác nhận nguồn dữ liệu.
- Kiểm tra mật khẩu chỉ chạy khi có cờ yêu cầu. Dùng các giá trị seeder có sẵn trong config `development.admin.password`, `development.demo_password`, `realistic_demo.password`. Nguồn không còn, mật khẩu ngẫu nhiên từng lần, hash khác driver hoặc thiếu bằng chứng lịch sử vẫn chưa được xác minh. Có thể đối chiếu nguồn quá khứ trên clone được phép, lấy tham chiếu từ kho bí mật. Không đưa các giá trị này vào CLI args, tài liệu, output hay commit.
- Cleanup giữ nguyên danh sách và nội dung Dealer, tài khoản ngoài manifest, hồ sơ nguồn chưa rõ, upload và snapshot vinh danh đã công bố. Điểm và xếp hạng tiếp tục tính theo hồ sơ thật được duyệt và quy tắc hiện hành. So sánh số lượng và SHA của dữ liệu giữ lại, cùng bộ ID/điểm trước và sau trên cùng kỳ đánh giá.
- Seeder dev/Phase 2A không chạy trên production. Realistic Demo không được gọi tự động từ scheduler hoặc `DatabaseSeeder`, nhưng môi trường demo có đường opt-in tường minh và nhập xác nhận. Trên production thật phải giữ `TOYOTA_DEMO_ENABLED=false`, `TOYOTA_DEMO_ALLOW_PRODUCTION=false`, `TOYOTA_DEMO_INCLUDE_IN_METRICS=false` và kiểm tra config cache/cron/CI trước mở traffic. Chỉ đặt `TOYOTA_DEMO_RETIRED=true` sau khi có biên nhận cleanup hợp lệ.

## Kết quả kiểm thử

- **PASS** 10 test / 94 assertion tập trung, dùng `php vendor/bin/phpunit --bootstrap tests/Fixtures/p09_final_bootstrap.php` với các case báo cáo, xác minh, cleanup, Admin còn lại, guard production và phiên sau reset. Artisan chạy thật với `toyota:cleanup-demo --dry-run --details --check-seeder-passwords` trên schema test và trả báo cáo đã lọc.
- Kiểm thử phạm vi rộng gồm cleanup, seeder legacy/realistic, mật khẩu, D01, xếp hạng và vinh danh, **119 test / 1.076 assertion, 1 FAIL**. Lỗi còn lại là kỳ vọng tổng số kỳ vinh danh công khai ở `DevelopmentDemoSeederTest.php:87`, tái hiện trên snapshot source trước task. Giữ hành vi công bố hiện có. Test retired D01 cũng từng lỗi trên baseline, đã sửa và chạy lại đạt trong lượt cuối.
- Môi trường MySQL cách ly `127.0.0.1:43320/toyota_testing`, xác nhận database, port, data directory và FK trước ghi fixture. Dùng cache/session/mail array và guard chặn DDL trong test. PHPUnit dùng transport backup giả theo test có sẵn, không xác nhận restore production. Không migrate/seed database nghiệp vụ và không chạy apply production.
- PHP lint, Pint và `git diff --check` PASS.

## Những lỗi còn tồn tại

Chưa có dry-run hay backup production để xác định ID, số lượng, danh sách 87 Dealer và Admin chính thức. Kết quả test hoặc bộ đếm local trong báo cáo cũ không xác minh được dữ liệu production.

## Task hoặc bước tiếp theo

### 1. Báo cáo và xác nhận danh sách

Trên release đã xác minh của đúng hệ thống, người vận hành chạy dry-run. Báo cáo chi tiết chỉ để lưu trong vùng riêng của đội vận hành. Đối chiếu từng ID với nguồn seeder, backup hoặc hồ sơ provisioning. So danh sách 87 đại lý mà Toyota xác nhận, không suy từ đúng số đếm 87. Lọc các ứng viên cần rà riêng, giữ hồ sơ chưa rõ nguồn và các award snapshots, dù có nhãn demo.

```bash
php artisan toyota:cleanup-demo --dry-run
php artisan toyota:cleanup-demo --dry-run --details
php artisan toyota:cleanup-demo --dry-run --details --check-seeder-passwords
```

Các nhóm xử lý gồm account Admin/Dealer/Sales, hồ sơ khách và review được xác minh trong `details.verified`. Account hoặc khách thuộc `details.review_only` cần xác minh riêng. `details.review_only.awards` chỉ phục vụ rà nguồn. Tài khoản thật trùng mật khẩu seeder giữ nguyên dữ liệu và được quay vòng mật khẩu.

### 2. Bảo vệ Admin chính thức và thu hồi quyền truy cập

- Xác nhận đúng ID, vai trò và quyền sở hữu tài khoản Admin chính thức. Kiểm tra có ít nhất một Admin chính thức ngoài tập cleanup đăng nhập được bằng phiên trình duyệt mới và mở được Admin. Khi thay mật khẩu Admin đang sử dụng, kiểm tra phương án truy cập dự phòng trước khi thu hồi phiên.
- Admin đổi mật khẩu qua trang hồ sơ hoặc luồng đặt lại mật khẩu được xác thực. Dùng giá trị ngẫu nhiên và riêng biệt từ trình quản lý mật khẩu. Hai luồng hiện dùng `Hash::make` và đổi remember token. Không truyền mật khẩu qua dòng lệnh, log hoặc biên bản. [Laravel Hashing](https://laravel.com/docs/13.x/hashing)
- Khi xử lý tài khoản đã được phê duyệt, kiểm kê và thu hồi token Sanctum đúng đối tượng bằng quan hệ `$user->tokens()->delete()` và hủy link reset còn hiệu lực qua `Password::broker()->deleteToken($user)`. Với session database, lọc theo `user_id` trên đúng connection/table của ứng dụng. Với file/cache/cookie, xác định cách thu hồi phiên theo driver trên clone và kiểm tra cookie cũ; việc đổi mật khẩu không thay thế bước kiểm chứng này. Nếu không thể cô lập phiên theo ID, cần phê duyệt cửa sổ thu hồi phiên ứng dụng và yêu cầu đăng nhập lại. Kiểm tra phiên cũ và PAT cũ đều bị từ chối, Admin chính thức đăng nhập lại được. [Laravel Sanctum](https://laravel.com/docs/13.x/sanctum#revoking-tokens) · [Laravel Authentication](https://laravel.com/docs/13.x/authentication#invalidating-sessions-on-other-devices)
- Cleanup xóa account có proof trong giao dịch, làm mất quyền xác thực của phiên web còn lưu gắn với account đó. Nếu dry-run báo phụ thuộc phiên/token/reset hoặc metadata sau seed, giữ guard và dừng apply. Sau backup và xác minh ID, người vận hành rà đúng phụ thuộc và thu hồi theo quy trình riêng đã duyệt. Chạy lại audit và lập plan mới sau bất kỳ thay đổi nào. Không đổi password/status tài khoản trong manifest rồi sửa fingerprint để ép xóa. Nếu bằng chứng nguồn đủ để vô hiệu hóa nhưng cleanup vẫn bị chặn bởi lịch sử, giữ bản ghi và dùng quy trình đình chỉ tài khoản đã duyệt, kèm kiểm tra phiên/token.

### 3. Backup, áp dụng và hậu kiểm

Backup riêng DB và storage trước mọi thao tác ghi. Duy trì maintenance và dừng queue, scheduler, import cùng các writer. Sau khi xử lý phụ thuộc hợp lệ, xác minh lại Admin, số Dealer, snapshot vinh danh và kết quả điểm trước khi chốt plan. Tạo backup chính thức và thử restore trên DB cách ly đúng schema. Các tham số xác nhận lấy từ lần audit/backup cuối. [Quy trình backup và restore chi tiết](toyota-demo-cleanup-production-readiness.md)

```bash
php artisan toyota:cleanup-demo --dry-run --details
php artisan toyota:cleanup-demo --backup
php artisan toyota:cleanup-demo --execute --allow-production \
  --plan=PLAN_HASH --receipt=/secure/path/receipt.enc \
  --restore-verified=DUMP_SHA256 --confirm=cleanup:ACTUAL_DATABASE
```

Nếu plan hoặc backup không còn khớp, giữ maintenance và làm lại audit, backup và restore thử. Sau apply, so Dealer, user ngoài phạm vi, bảng phụ thuộc và SHA snapshot, rồi đối chiếu điểm, bảng xếp hạng và các trang công khai. Xác thực Admin chính thức và kiểm tra phiên/token bị thu hồi. Chỉ mở traffic sau khi hậu kiểm đạt. Không dùng `migrate:fresh`, `db:seed`, cleanup demo legacy hoặc `toyota:reset-demo-data` cho Task 08.

### 4. Rollback

- Lỗi trước commit được rollback trong giao dịch. Nếu mất kết nối gần commit hoặc lỗi ghi receipt sau commit, xác minh trạng thái thật trước khi thử lại. Giữ maintenance.
- Trước mở traffic, DBA có thể restore bản dump đầy đủ đã thử trên clone sau khi so SHA. Khôi phục config tương ứng, lưu riêng biên nhận retirement của lần cleanup trước khi vô hiệu hóa nó. Đánh giá và thu hồi lại mật khẩu/session/token cũ có thể xuất hiện lại từ backup trước khi mở truy cập.
- Nếu đã có ghi mới sau cleanup, giữ backup hiện trạng và đối chiếu trên clone để lập kế hoạch reconcile. Không restore đè dữ liệu mới. Dùng quy trình rollback chính thức với DBA và chủ dữ liệu.
