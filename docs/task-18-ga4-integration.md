# Task 18 – Tích hợp Google Analytics 4

## Mục tiêu

Đo lượt xem trang công khai, lần bắt đầu nhập form, đăng ký khách hàng và đăng ký nhân viên đã lưu thành công. Cấu hình Measurement ID qua Laravel, bảo vệ dữ liệu cá nhân và giữ nguyên nghiệp vụ.

## Trạng thái

BLOCKED — source và kiểm thử cục bộ cho GA4 đã hoàn tất. Xác minh với Google chờ Measurement ID và quyền vào property.

## Hiện trạng trước khi chỉnh sửa

Đã đọc tracking khôi phục ngữ cảnh, D02–D06, sidebar thành công, đăng ký Sales và trang bảo mật. Source Laravel hiện có các layout riêng cho trang công khai, đăng ký theo đại lý và đăng ký tài khoản. Không tìm thấy GA4/GTM hoặc cơ chế consent analytics trong các layout này. Checkbox của khách dùng để đồng ý xử lý hồ sơ. Google tag có sẵn trong microsite HTML độc lập dưới `public/`. Những microsite đó nằm ngoài luồng Laravel của Toyota Community.

Luồng khách hai bước lưu hồ sơ và receipt trong giao dịch có khóa. Route thành công có thể được mở lại từ receipt đã lưu. Luồng Sales đã dùng flash `sales_registered` sau khi tài khoản được tạo. Còn một nhánh đăng ký khách cũ hỗ trợ cả redirect HTML và JSON.

## Các file source code liên quan

- Cấu hình và logic dùng chung `.env.example`, `config/analytics.php`, `app/Services/PublicAnalytics.php`.
- Backend `app/Http/Controllers/DealerRegistrationController.php` và `app/Http/Controllers/DealerRegistrationFinalController.php`.
- Blade dùng chung `resources/views/components/public/{analytics,layout}.blade.php`, `resources/views/components/competition/{layout,account-layout}.blade.php` và `resources/views/components/dealer-registration/{layout,step-one}.blade.php`.
- Blade màn/form `resources/views/auth/{login,register}.blade.php`, `resources/views/components/dealer-registration-form.blade.php`, `resources/views/dealers/registration/step-two-content.blade.php`.
- Kiểm thử `tests/Feature/{AccountRegistrationApprovalTest,DealerRegistrationFinalTest}.php`.

`routes/web.php`, controller tài khoản và middleware header được đọc để đối chiếu.

## Những thay đổi đã thực hiện

- Thêm `resources/views/components/public/analytics.blade.php` vào layout Competition (gồm trang chủ), layout đăng ký đại lý, layout Public, layout tài khoản và trang đăng nhập.
- Gắn `data-ga4-form` vào form đăng ký tài khoản, form thông tin liên hệ, form thông tin xe và form khách HTML cũ.
- Thêm flash `ga4_customer_registered` sau khi giao dịch tạo hồ sơ khách mới thành công. Nhánh POST lặp lại có receipt chỉ chuyển đến trang thành công. Nhánh khách cũ phát sự kiện qua trang đích HTML. Hợp đồng phản hồi API JSON giữ như hiện có.
- Cập nhật kiểm thử đăng ký khách và Sales để kiểm tra tín hiệu backend và reload trang đích.

## Quyết định kỹ thuật quan trọng

- Chỉ bật trên `APP_ENV=production` với hostname dạng domain công khai và Measurement ID đúng định dạng. Bỏ qua localhost, địa chỉ IP, tên miền local thông dụng, Admin, dashboard nội bộ và URL đặt lại mật khẩu.
- `page_view` được gửi thủ công một lần mỗi lần tải tài liệu. `form_start` được gửi khi người dùng nhập hoặc đổi giá trị lần đầu trong mỗi form đăng ký trên tài liệu đang mở. `generate_lead` được phát trên trang đích khi có flash đúng đại lý. `sign_up` sử dụng flash đăng ký Sales đã có. Đăng ký Quản lý đại lý và bổ sung hồ sơ không phát sự kiện chuyển đổi.
- Payload dùng tên route, origin và đường dẫn mẫu cố định. Không đọc giá trị trường, query, fragment, slug, mã hồ sơ, tiêu đề HTML động hoặc referrer gốc cho payload. `page_referrer` đặt rỗng, `ignore_referrer` bật và trang có Google tag dùng chính sách `no-referrer`.
- Website Laravel hiện chưa có consent analytics. Checkbox xử lý hồ sơ phục vụ việc đăng ký. Tích hợp đặt consent quảng cáo ở trạng thái từ chối và tắt Google Signals, cá nhân hóa quảng cáo.

## Kết quả kiểm thử

- **PASS** PHP lint cho PHP thay đổi, Pint cho source và `DealerRegistrationFinalTest.php`, `git diff --check`. `AccountRegistrationApprovalTest.php` có ba cảnh báo Pint trùng với bản HEAD trước task.
- Chrome qua Playwright, Blade thật và Google script giả lập bằng chặn Network, **PASS**. Xác nhận nhánh thiếu ID, ID sai, local/testing, IP/localhost, Admin và reset mật khẩu không tải tag. Trên fixture có tag, xác nhận một request script không có HTTP Referer, một lệnh `page_view` và một `form_start` khi nhập nhiều trường. Query, fragment, slug, referrer và giá trị kiểm thử không xuất hiện trong hàng đợi `dataLayer`. Không chuyển sự kiện fixture sang Google.
- `php vendor/bin/phpunit --bootstrap tests/Fixtures/p09_final_bootstrap.php` với `DealerRegistrationFinalTest`, `DealerRegistrationDraftTest`, `AccountRegistrationApprovalTest` và `RegistrationLookupTest`, **102 tests / 1.154 assertions PASS**. Xác nhận validation lỗi, tạo hồ sơ, tách Sales và Quản lý đại lý, refresh và POST lặp.
- Chạy thêm `RegistrationBusinessIntegrationTest` trong cùng bộ, **121 tests / 1.456 assertions, 3 FAIL**. Một lỗi tính điểm lịch sử khi chuyển nhân viên, hai lỗi nhãn ODO ở hồ sơ chi tiết. Chạy lại đúng ba trường hợp trên source HEAD trước task cho cùng kết quả.
- Lượt đầu trên MySQL test đã có ở port 3306 gặp schema cũ thiếu `program_settings`. Kết quả ở trên dùng tiến trình MySQL 8.0.30 dùng một lần ở `127.0.0.1:43318`, schema `toyota_testing`, cache/session/mail array và guard chặn DDL khi chạy test. Chỉ chạy migration để tạo schema trong tiến trình dùng một lần, sau khi kiểm tra port, database và data directory thực tế. Không migrate database đã có hay triển khai production.
- Đã tắt tiến trình MySQL ở port 43318. Sandbox chặn xóa đệ quy thư mục fixture và snapshot. Các artifact thử nghiệm còn trong vùng Git bỏ qua tại `.laravel-tools/ga4-mysql`, `.laravel-tools/ga4-baseline` và `.laravel-tools/ga4-baseline.zip`.

## Những lỗi còn tồn tại

Workspace chưa có Measurement ID được cấu hình để kiểm chứng request GA4 thực tế, Google Tag Assistant và DebugView.

Ba lỗi hồi quy điểm/ODO và cảnh báo Pint đã được tái hiện trên HEAD. Kết quả test cũ trong các tracking D02–D06 và sidebar phản ánh phiên bản và schema của những lượt đó. Báo cáo này dùng kết quả vừa chạy để đánh giá Task 18.

## Task hoặc bước tiếp theo

Khi phát hành, cấu hình Web data stream GA4 của Toyota Community, tắt Enhanced Measurement trên stream để tránh sự kiện tự động, gồm thay đổi lịch sử trang và tương tác form. Kiểm tra cấu hình Google tag và GTM để xác nhận chỉ có một tag gửi vào stream, đồng thời để User-provided data collection ở trạng thái tắt. Đặt `GA4_MEASUREMENT_ID` của stream trong `.env` trên máy chủ được phép đo, rồi tạo lại cache Laravel trong release. [Pageviews](https://developers.google.com/analytics/devguides/collection/ga4/views) · [Enhanced Measurement](https://support.google.com/analytics/answer/9216061)

```bash
php artisan config:cache
php artisan view:cache
```

Task không có migration hoặc bundle frontend mới. Để tắt GA4, đặt `GA4_MEASUREMENT_ID=` và chạy lại `php artisan config:cache`.

Với ID hợp lệ và quyền vào property, mở Tag Assistant để kết nối tên miền được phép đo. Trong DevTools Network, kiểm tra một request `gtag/js` và các request GA4 `g/collect`, gồm `en`, `dl`, `dr`, `dt` và `ep.*`. Thử các URL kiểm thử có query/fragment, thao tác vào form, submit lỗi, đăng ký khách thành công, đăng ký Sales thành công và tải lại hai trang đích. Xác nhận Admin và local không có request GA4. Trong DebugView, xác nhận tên sự kiện và số lần phát tương ứng, dùng dữ liệu kiểm thử trên môi trường cách ly đã được phép đo. [Tag Assistant](https://support.google.com/tagassistant/answer/10039345) · [DebugView](https://support.google.com/analytics/answer/7201382)
