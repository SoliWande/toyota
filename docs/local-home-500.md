# Lỗi 500 trang chủ local ngày 28/12/2026
## Mục tiêu
Chẩn đoán và khôi phục GET / tại toyota.test.
## Trạng thái
DONE
## Hiện trạng trước khi chỉnh sửa
HTTP 500. Log chỉ đến CompetitionTime dòng 14 nhận null. Cache ngày 20/11 thiếu app.business_timezone đã khai báo trong config/app.php ngày 28/12 theo docs/vietnam-ranking-timezone.md.
## Các file source code liên quan
config/app.php, app/Services/CompetitionTime.php, app/Services/LeaderboardService.php, app/Http/Controllers/LandingPageController.php. Không sửa source. Tài liệu mới docs/local-home-500.md.
## Những thay đổi đã thực hiện
Đã kiểm tra cấu hình không cache trong tiến trình riêng. Chạy php artisan config:clear thành công. Khi GET / lại, log báo thiếu campaign.privacy. Đã đối chiếu docs/privacy-policy-page.md và routes/web.php rồi chạy php artisan route:clear thành công do cache route 20/11 thiếu route này.
## Quyết định kỹ thuật quan trọng
Xóa cache cấu hình local sau khi đối chiếu môi trường, URL, khóa, cipher, kết nối MySQL và driver session trùng nhau. Xóa thêm cache route theo lỗi thứ hai, giữ nguyên session và cache dữ liệu.
## Kết quả kiểm thử
GET / trả 500 trước sửa. PHP không cache đọc Asia/Ho_Chi_Minh.
## Những lỗi còn tồn tại
Không còn lỗi 500 trong phạm vi kiểm tra. Sau xử lý, curl.exe GET / trả 200 và HTML có cả hai JPG. HEAD /bao-mat-thong-tin và hai ảnh đều trả 200.
## Task hoặc bước tiếp theo
Không cần bước xử lý thêm trên local.
