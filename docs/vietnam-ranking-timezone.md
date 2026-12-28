# Task 07 – Lịch Việt Nam và đối soát xếp hạng – 28/12/2026

## Mục tiêu
Đổi lịch thi đua sang Asia/Ho_Chi_Minh, bảo toàn dữ liệu gốc và C07/C08 V1.

## Trạng thái
DONE — hoàn tất phạm vi Task 07, còn 6 lỗi hồi quy có sẵn ngoài phạm vi.

## Hiện trạng trước khi chỉnh sửa
Đọc AGENTS.md, awards-timezone-publication-audit, leaderboard-regression-contract-refinement,
phase-p10a-admin-awards, phase-p09m-admin-c08-refinement, phase-p09r-penalty-ledger.
Task 07 thay đề xuất giữ lịch UTC trong audit cũ. Kết luận chưa có publish đã lỗi thời
theo PublishAuditedAward, AwardPublicationReadiness và MonthlyDealerScores hiện hành.
Lưu mốc 71 file đã đổi trước khi sửa.

## Các file source code liên quan
LeaderboardService, MonthlyDealerScores, AwardResults, CreateAndFreezeBatch,
CohortBuilder, dashboard, public profile, bộ lọc, Blade, config và tests.

Danh sách 64 file so với mốc trước Task 07

- `app/Actions/CallAudit/CreateAndFreezeBatch.php`
- `app/Actions/CreateAwardDraft.php`
- `app/Actions/PublishAuditedAward.php`
- `app/Console/Commands/RecalculateRankings.php`
- `app/Http/Controllers/Admin/AwardController.php`
- `app/Http/Controllers/Admin/DashboardController.php`
- `app/Http/Controllers/Admin/DealerPenaltyController.php`
- `app/Http/Controllers/Admin/SubmissionReviewController.php`
- `app/Http/Controllers/LeaderboardController.php`
- `app/Http/Controllers/PublicDealerController.php`
- `app/Services/AwardPublicationReadiness.php`
- `app/Services/AwardResults.php`
- `app/Services/CallAudit/CohortBuilder.php`
- `app/Services/CallAudit/ImpactPreviewReadModel.php`
- `app/Services/CallAudit/PenaltySimulationReadModel.php`
- `app/Services/CallAudit/WorkspaceReadModel.php`
- `app/Services/CompetitionTime.php`
- `app/Services/LeaderboardService.php`
- `app/Services/RankingReconciliation.php`
- `app/Services/SalesPublicProfile.php`
- `config/app.php`
- `docs/vietnam-ranking-timezone.md`
- `resources/views/admin/awards/index.blade.php`
- `resources/views/admin/awards/show.blade.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/dealer-registrations.blade.php`
- `resources/views/admin/dealers/show.blade.php`
- `resources/views/admin/group-lookup/index.blade.php`
- `resources/views/admin/sales/show.blade.php`
- `resources/views/admin/submissions/index.blade.php`
- `resources/views/admin/submissions/queue-detail.blade.php`
- `resources/views/admin/submissions/show.blade.php`
- `resources/views/auth/account-status.blade.php`
- `resources/views/competition/home.blade.php`
- `resources/views/components/admin/topbar.blade.php`
- `resources/views/components/competition/award-panel.blade.php`
- `resources/views/components/competition/award-period.blade.php`
- `resources/views/components/competition/awards-page.blade.php`
- `resources/views/components/competition/pending-staff.blade.php`
- `resources/views/components/competition/staff-customer-detail.blade.php`
- `resources/views/components/dealer-awards.blade.php`
- `resources/views/components/dealer-customer-list.blade.php`
- `resources/views/dealer/dashboard.blade.php`
- `resources/views/dealer/sales/index.blade.php`
- `resources/views/leaderboard/index.blade.php`
- `resources/views/sales/dashboard.blade.php`
- `resources/views/sales/submissions/index.blade.php`
- `resources/views/sales/submissions/saved.blade.php`
- `tests/Feature/AdminCallAuditImpactPreviewTest.php`
- `tests/Feature/AdminDealerPenaltyFinalTest.php`
- `tests/Feature/AdminShellTest.php`
- `tests/Feature/AwardPublicationFinalTest.php`
- `tests/Feature/AwardWorkflowTest.php`
- `tests/Feature/CallAuditFreezeTest.php`
- `tests/Feature/CallAuditSamplingTest.php`
- `tests/Feature/CompetitionHomepageTest.php`
- `tests/Feature/FinalCallAuditUatTest.php`
- `tests/Feature/LeaderboardServiceTest.php`
- `tests/Feature/MonthlyDashboardTest.php`
- `tests/Feature/RecalculateRankingsTest.php`
- `tests/Feature/SalesPublicProfileTest.php`
- `tests/Support/CallAuditFreezeFixtures.php`
- `tests/Unit/CompetitionTimeTest.php`
- `tests/Unit/LeaderboardPeriodTest.php`

## Những thay đổi đã thực hiện
Audit local chỉ đọc. Laravel app.timezone cố định UTC, không dùng APP_TIMEZONE.
MySQL không SET timezone, session SYSTEM, SE Asia Standard Time, NOW lệch UTC 7h.
submitted_at/reviewed_at và biên awards là DATETIME, batch DATETIME(6), created_at
và updated_at hồ sơ là TIMESTAMP phụ thuộc session. Model ghi now() và đọc
immutable_datetime theo UTC. DATETIME không tự chứng minh nguồn gốc import.

## Quyết định kỹ thuật quan trọng
Giữ nguyên clock lưu trữ. Tính biên nửa mở theo lịch Việt Nam và chuyển về UTC.
Không cập nhật snapshot, winner, ledger, audit hay timestamp gốc.

### Nguồn điểm, lệch kỳ và phạm vi
- Điều kiện của LeaderboardService vẫn là approved, vai trò Sales hoặc dealer_qr
  không có Sales, DemoSubmissionScope và quy tắc chống trùng hiện có.
  Đại lý lấy từ submissions.dealer_id. Thời gian là submitted_at khi khai báo.
  Không đổi sang reviewed_at hay created_at. Điểm tháng đại lý bằng số hồ sơ
  trừ ledger của monthly_scope_key, hiển thị tối thiểu 0. Giữ nguyên thứ tự
  score DESC, MAX(submitted_at) ASC, id ASC. Không áp chế tài đại lý cho Sales.
- Trước đây kỳ và một số nhãn dùng UTC, C07 đã đổi riêng một số giờ sang VN.
  Tháng nào có hồ sơ đủ điều kiện trong 7 giờ cuối ngày cuối tháng UTC
  đều có thể đổi điểm, thứ tự và Top 3 ở cả hai tháng. Tuần đổi từ thứ Hai
  UTC sang thứ Hai VN. Tháng 12/2026 dùng [2026-11-30 17:00:00Z, 2026-12-31 17:00:00Z).
  Không dùng thời điểm cuối ngày hoặc cộng offset. MySQL local cột submitted_at
  chính xác tới giây, test microsecond dùng Carbon và không sửa schema.
- Trước khi dịch vụ MySQL trên 3306 chuyển sang Open Server, truy vấn chỉ đọc
  Laragon local cho 3 approved cùng 2026-11-02 09:52:48, 3 pending và 2 rejected.
  Không có award hoặc batch. Không có approved sát biên tháng trong mẫu đó.
  Không suy rộng sang production. Open Server không chứa hai schema Toyota.
- Không tìm thấy whereDate/whereMonth/whereYear, SQL GROUP BY DATE/MONTH/YEAR,
  scheduler chốt kỳ hoặc export xếp hạng khác cần đổi. Thay DATE_FORMAT ở hồ sơ
  Sales bằng ba khoảng biên trong một truy vấn. Scheduler hiện chỉ dọn receipt.
  JS không chọn kỳ bằng đồng hồ client. Date.parse C08 tính thời hạn claim
  theo instant. JSON biên kỳ impact có offset Việt Nam. ISO instant của bằng chứng,
  retry và thời gian gốc đã ký giữ nguyên. Không sửa thời hạn 24h hoặc 48h.

### Đối soát và bảo vệ công bố
- Phạm vi mặc định --all tính từ tháng đầu đến cuối có hồ sơ tính điểm cùng
  các kỳ có award tháng, publication, batch hoặc chế tài. --month gồm cả kỳ kề
  có chuyển hồ sơ. moved_ids đếm duy nhất trong phạm vi yêu cầu, transfers mỗi
  kỳ liệt kê cả đầu vào và đầu ra nên không cộng tổng các hàng.
- Trước/sau là hai phép chiếu trên cùng trạng thái nguồn hiện tại với lịch cũ
  và lịch mới. Không phải khôi phục trạng thái tại thời điểm công bố. So sánh
  độc lập với snapshot thật, gồm cả cờ khác biệt Sales nội bộ. Chỉ dùng ID
  hồ sơ khi chuyển kỳ, không xuất tên, điện thoại hay Facebook khách.
- Không có bảng điểm tích lũy hoặc cache BXH đang được đọc. SQL tính trực tiếp
  nên đổi release đã đổi kết quả live. --apply đối soát lại và forget riêng
  leaderboard:month:YYYY-MM sau transaction thành công. Đây là khóa dự phòng,
  không flush cache chung, không ghi bảng điểm mới, không đụng draft đăng ký.
  GET_LOCK trên MySQL loại trừ command đồng thời. Yêu cầu REPEATABLE-READ
  hoặc SERIALIZABLE, transaction đọc nhất quán và rollback khi lỗi.
- Dùng --export để tạo storage/app/private/rankings/<UUID>/rankings.json
  và published-conflicts.json. Bảo vệ quyền đọc và giữ cùng mã release.
  calendar_conflict báo khác biên cũ, conflicting_batch_ids là bằng chứng
  khác lịch. Không đóng băng lại hoặc coi mẫu khác lịch là đủ cho công bố.
  C07 chặn publish draft cũ hoặc kỳ trùng. Không tạo thêm draft cùng kỳ.
  C08 mới dùng leaderboard_vietnam_v2, calendar_zone Asia/Ho_Chi_Minh và
  biên lưu UTC. Dữ liệu đã đóng băng vẫn theo manifest gốc.
- supplemental_dealer_ids là các đại lý Top 3 mới chưa có stratum C07,
  không kết luận cuộc gọi đã hoàn thành. Mẫu 0 hiện ở empty_sample_dealer_ids
  phải đối soát riêng. Giữ once_per_dealer_max64_generations_v1, 5 khách mỗi
  đại lý theo khả năng lấy mẫu, không lấy lại cho đại lý đã có stratum.
  Với draft tương thích, Admin dùng quy trình bổ sung hiện có sau phê duyệt,
  hoàn tất gọi, giải quyết findings, áp chế tài và kiểm tra lại Top 3 cuối kỳ.
  Kỳ đã công bố cần phê duyệt riêng trước khi có luồng điều chỉnh theo phiên bản,
  lưu snapshot gốc, ID bằng chứng, lý do, người phê duyệt, thời điểm, kết quả
  trước/sau và khóa idempotency. Nếu phải hoàn tác thì ghi sự kiện bù tham chiếu
  phiên bản gốc. Không có thao tác tự mở khóa, ghi đè hay tái công bố trong task này.

## Kết quả kiểm thử
Preflight php docs/figma/qa/competition-db-check.php PASS, toyota_testing 23 bảng.

### Đối soát thực tế

- Khi Open Server chiếm cổng 3306, không tìm thấy toyota. Chỉ khi đã xác nhận
  Laragon MySQL hoạt động lại tại 127.0.0.1:3306 và đúng datadir mới chạy
  `php artisan toyota:recalculate-rankings --dry-run --all --export` thành công.
  Local có một kỳ 11/2026, đại lý DEMO-P2A-ACTIVE, 3 hồ sơ, 3 điểm, hạng 1
  trước và sau, chưa công bố, 0 chuyển kỳ, 0 xung đột. JSON local trong
  `storage/app/private/rankings/57bb3a19-19d6-4634-8011-85f2a7378e56/`.
- Fixture riêng trong transaction của toyota_testing trên cổng 3317, 5 hồ sơ
  đủ điều kiện, 2 hồ sơ ID 2343 và 2344 chuyển từ 12/2026 sang 01/2027.
  T07-1 từ 2 điểm hạng 1 xuống 0 và ra khỏi BXH tháng 12, sang tháng 1
  có 2 điểm hạng 1. Top 3 tháng 12 từ T07-1, T07-3, T07-4 sang T07-3,
  T07-4, T07-2. Đã xuất 1 xung đột giả lập, không thay snapshot.
  Kết quả này chỉ kiểm tra độ nhạy của tool, không mô tả production.

### Kiểm thử

- PHP 8.5.11, PHPUnit 12.5.40, MySQL 8.0.30. Dùng MAIL_MAILER=array,
  CACHE_DRIVER=array, `php vendor/bin/phpunit --bootstrap docs/figma/qa/competition-test-bootstrap.php --do-not-cache-result`.
- 10 test CompetitionTimeTest và RecalculateRankingsTest PASS, 84 assertions,
  gồm kiểm tra khóa hai kết nối, rollback, giữ cache khi lỗi, tính lại hai lần,
  truy cập Admin và website, lọc ngày, xuất JSON riêng và bảo toàn snapshot.
- Trong khi chuyển dịch vụ, đã tạo instance tạm chỉ bind loopback 3317,
  kiểm tra datadir và TestDatabase, chạy schema migration trong toyota_testing
  trống trên instance tạm. Không migrate Laragon, không sửa .env hoặc dịch vụ của người dùng.
  Bản chạy tạm đổi cổng 3306 sang 3317 trong các bản sao test có worker ghim cổng
  và bộ kiểm tra schema. Bật TOYOTA_RUN_DEALER_PENALTY_SCHEMA_TESTS=1 trên DB
  riêng. Schema ledger PASS 5 test, 151 assertions. Sau test 0 hồ sơ, batch,
  award trên instance này và đã shutdown instance tạm. Policy môi trường chặn dọn thư mục MySQL
  tạm, còn %TEMP%/toyota-isolated-281226-07 và bản test ở %TEMP%/toyota-test-port-07.
- Sau khi Laragon hoạt động lại, chạy nguyên bản trên toyota_testing 3306 với
  CompetitionTime, RecalculateRankings, FinalCallAuditUat, AwardWorkflow,
  AwardPublicationFinal, LeaderboardPeriod, LeaderboardService, AdminDealerPenaltyFinal,
  AdminCallAuditImpactPreview, CallAuditSampling, CallAuditFreeze, CompetitionHomepage,
  AdminShell, SalesDashboard, SalesPublicProfile. PASS 234 test, 2332 assertions,
  gồm kiểm tra đồng thời, bảo vệ ledger, bằng chứng, kiểm tra bổ sung và publish.
  Sau chạy 0 customer_submissions, call_audit_batches, award_winners trong DB test.
- Lượt mở rộng 700 test, 7227 assertions, 694 đạt và 6 lỗi trùng các lỗi đã
  quan sát trong lượt mốc. Không có skip ở lượt này. Gồm các nhóm Leaderboard,
  Award, CallAudit, Penalty, Dashboard, SalesPublicProfile, PublicDealer, SubmissionQueue,
  DealerRegistrationReporting, DealerCustomerPresentation, AccountStatusPresentation,
  CompetitionHomepage, PrivacyPolicyPage, AdminGroupLookup, AdminShell, CompetitionTime
  và RecalculateRankings trong tests/Unit và tests/Feature. Một lượt trung gian
  gặp biển số fixture ngẫu nhiên bị trùng, chạy lại SalesDashboardTest thành công.
- Chrome Playwright tại 320, 390 và 1440 px với múi giờ Los Angeles, TP.HCM và Tokyo
  đều hiển thị 01/12/2026 – 31/12/2026, Giờ Việt Nam (GMT+7), không tràn ngang.
  Đã xem ảnh 320 và 1440. Không đối chiếu trực tiếp Figma.
- PHP lint và git diff --check đã chạy trên workspace. Không thực hiện deploy.

## Những lỗi còn tồn tại
Chưa xác minh dữ liệu production, không kết nối production. Sáu lỗi hồi quy
đã có từ trước trong các phần không thay đổi bởi Task 07 gồm AdminDashboardTest
18 truy vấn so với 17, DashboardNavigationTest thiếu link Sales và thông báo
đại lý ngừng nhận đăng ký, MonthlyDashboardTest tổng Sales 25 so với danh sách
23 active và thiếu chữ Tháng này, PublicLeaderboardTest thiếu nhãn xếp hạng
toàn chương trình. Không sửa logic hoặc hạ tiêu chí test để che lỗi.

## Task hoặc bước tiếp theo
### Backup, triển khai và rollback do người vận hành thực hiện

1. Kiểm tra đúng môi trường, phiên bản code, PHP UTC, @@session.time_zone,
   UTC_TIMESTAMP(6), NOW(6), kiểu cột và nguồn import. Đối chiếu vài hồ sơ
   sát biên với thời điểm có offset đáng tin cậy. Nếu có dữ liệu trộn giờ,
   dừng triển khai và phân loại theo nguồn. Không đổi DB_TIMEZONE hay APP_TIMEZONE.
2. Tạm ngừng tạo kỳ, freeze, công bố, xử lý chế tài và đồng bộ các node.
   Giữ release cũ, cấu hình và APP_KEY trong nơi lưu bí mật riêng. Sao lưu
   bằng tài khoản đã cấu hình an toàn, thay đường dẫn và tên DB thực tế.
   Kiểm thử khôi phục ở môi trường cách ly, đối chiếu số lượng và bằng chứng
   trước khi chuyển release. Không ghi backup vào thư mục public.

```sh
mysqldump --login-path=toyota --single-transaction --quick --hex-blob --routines --triggers --events --no-tablespaces --result-file=/secure/backup/toyota-before-t07.sql DB_NAME
```

3. Từ release mới đã review và chưa nhận traffic, dùng cấu hình đúng, tránh dùng
   chung cache cấu hình và Blade với release đang chạy. Chạy thử trên bản sao
   đã xác minh trước, rồi mới dry-run production. Không cần migration cho Task 07.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan config:clear
php artisan config:cache
php artisan view:clear
php artisan view:cache
php artisan toyota:recalculate-rankings --dry-run --all --export
php artisan toyota:recalculate-rankings --dry-run --month=2026-12 --export
```

4. Đối chiếu hai JSON, lưu kết quả theo release. Chốt nguồn timestamp, cách xử lý
   draft cũ, batch khác lịch, ledger vẫn ở tháng gốc và trường hợp thay người
   nhận giải. Chỉ chuyển traffic sau khi được phê duyệt vì BXH trực tiếp thay đổi
   ngay khi chạy code mới. Dùng một trong hai lệnh apply theo phạm vi đã duyệt.
   Khởi động lại worker nếu có, reload PHP theo cách vận hành của hệ thống.
   Không dùng cache:clear toàn cục vì còn dữ liệu nháp và khóa dùng chung.

```sh
php artisan toyota:recalculate-rankings --all --apply --export
php artisan toyota:recalculate-rankings --month=2026-12 --apply --export
php artisan queue:restart
```

5. Kiểm tra lại website, Admin, thống kê, hai kỳ liền kề, C07/C08, công bố cũ và
   ledger. Nếu phải rollback, dừng thao tác nghiệp vụ, lưu báo cáo và kiểm tra
   kỳ/batch đã phát sinh sau cutover. Khi chưa phát sinh dữ liệu lịch mới,
   chuyển lại release trước và chạy lại config:clear, config:cache, view:clear,
   view:cache, queue:restart. Không cần reverse migration hoặc restore DB do
   command không sửa dữ liệu. Nếu có kỳ mới thì giữ khóa thao tác C07/C08,
   đối soát phiên bản lịch trước khi quay lại. Không ghi đè dữ liệu mới bằng
   backup cũ. Chỉ dùng bản sao lưu theo kế hoạch phục hồi đã kiểm chứng.
