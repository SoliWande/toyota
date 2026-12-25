# Link chia sẻ Facebook cá nhân

## Mục tiêu
Chấp nhận link chia sẻ hồ sơ và lưu URL gốc.

## Trạng thái
DONE — 01/12/2026

## Hiện trạng trước khi chỉnh sửa
Đã đọc tracking khôi phục ngữ cảnh và đối chiếu source. Sales, đăng ký QR, bổ sung và duyệt dùng FacebookUrlNormalizer. Model tính khóa đối chiếu riêng khi lưu. Luồng bổ sung ghi URL chuẩn hóa vào trường gốc. Form QR tự thêm scheme trước khi lưu. Git status bị chặn do ownership.

## Các file source code liên quan
FacebookUrlNormalizer.php, SubmissionVerification.php, DealerRegistrationFinalController.php, dealer-registration.js và FacebookProfileUrlTest.php.

## Những thay đổi đã thực hiện
Đã kiểm tra các nơi ghi và đọc URL. Blade mở URL chuẩn hóa và dùng dữ liệu đã escape.

## Quyết định kỹ thuật quan trọng
Giữ token phân biệt hoa thường trong khóa đối chiếu, dùng host chính thức và giới hạn theo cột khóa 255 ký tự. Các alias khác nhau chỉ có thể đối chiếu theo chuỗi URL.

## Kết quả kiểm thử
Chờ chạy unit và kiểm tra frontend.

## Những lỗi còn tồn tại
Frontend dùng URL parser tự chuẩn hóa một số đầu vào trước khi kiểm tra.

## Task hoặc bước tiếp theo
Sửa validation, kiểm tra hai phía bằng các ví dụ hợp lệ và sai.

## Cập nhật hoàn tất ngày 01/12/2026
Laravel và dealer-registration.js chấp nhận đường dẫn /share/{token} với dấu gạch cuối tùy chọn. Frontend kiểm tra host và đường dẫn trước khi trình duyệt chuẩn hóa. Model tiếp tục lưu URL gốc và tính URL chuẩn hóa riêng. Luồng QR và bổ sung đã bỏ bước ghi đè giá trị gốc. Đã rà Blade dùng link chuẩn hóa để mở hồ sơ. Đối chiếu thực hiện cục bộ.

PHPUnit chạy FacebookProfileUrlTest thành công 34 ca. Sau khi competition-db-check.php xác nhận MySQL loopback toyota_testing, chạy CustomerSubmissionTest, RegistrationLookupStatesTest và DealerRegistrationFinalTest với competition-test-bootstrap.php thành công 85 ca. Test bổ sung trong RegistrationLookupStatesTest kiểm tra chuỗi gốc có query và token hỗn hợp hoa thường sau khi đọc lại từ DB. Kiểm tra hàm JS bằng Node với 11 URL thành công. npm run build thành công. Không còn lỗi trong các ca này. Kiểm tra hiển thị dựa trên Blade và HTTP test, chưa chạy trình duyệt cho task validation.
