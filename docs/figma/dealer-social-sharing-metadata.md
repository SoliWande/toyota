# Task 16 – Metadata chia sẻ đại lý

## Mục tiêu
Render Open Graph theo từng đại lý với canonical HTTPS trên production, ảnh công khai và kích thước đúng.

## Trạng thái
DONE cho triển khai, kiểm tra local và thu thập baseline production. Xem giới hạn xác minh crawler bên dưới.

## Hiện trạng trước khi chỉnh sửa
Ngày 28/12/2026, đã đọc AGENTS.md, website-competition-dealer-sync.md, dealer-manager-introduction-sync.md và phase-2c-3-release-readiness.md. Landing QR theo slug có canonical, hồ sơ B15 theo ID chưa có canonical và chưa có component Open Graph Laravel dùng chung. Hai route hiện phục vụ mục đích riêng. Ảnh đại lý do Admin tải lên được lưu dưới dealer_photos. Route ảnh giới thiệu có thể trả avatar quản lý theo mapping công khai. Production domain xuất hiện trong metadata các microsite cùng repository. Working tree có nhiều task trước, giữ nguyên.

## Các file source code liên quan
DealerProfile, PublicDealerController, DealerProfileMediaController, routes/web.php, layout dealer-registration và competition, view landing và hồ sơ, feature test.

## Những thay đổi đã thực hiện
Đã rà source canonical, route media, ảnh chương trình, robots.txt và phạm vi chia sẻ.
Thêm DealerSharingMetadata, component Blade dealer-sharing-meta và route GET dealers/{id}/share-image. PublicDealerController truyền metadata vào layout D01 và B15. Escape qua Blade và render đúng một canonical mỗi trang. Meta và canonical dùng HTTPS trên production từ canonical origin hiện có. Trang chi tiết giữ header private, no-store. Ảnh chia sẻ theo ID có public max-age=300, đúng MIME và nosniff.

## Quyết định kỹ thuật quan trọng
Dùng cùng component Open Graph trên hai layout hiện có với scope chỉ hai trang chi tiết. Dùng canonical slug từ DealerProfile. Ảnh chia sẻ chỉ đọc từ kho ảnh đại lý hoặc asset chương trình. Tách route ảnh chia sẻ khỏi avatar quản lý để cache cũ không trỏ tới ảnh người dùng.
Đọc đúng kích thước ảnh gốc. Ưu tiên ảnh 1200×630 khi đại lý cung cấp. Ảnh chương trình dùng hero desktop PNG 1440×680 có sẵn và đã phục vụ công khai. Chỉ xuất secure_url khi URL ảnh là HTTPS. QR legacy dùng cùng canonical để giữ một link chuẩn.

## Kết quả kiểm thử
MySQL loopback 127.0.0.1, APP_ENV=testing, DATABASE()=toyota_testing, xác minh bằng CallAuditFreezeFixtures::assertLocal. Chạy php vendor/bin/phpunit --colors=never --do-not-cache-result với DealerSharingMetadataTest, DealerProfileTest, DealerManagerIntroductionTest và CampaignRulesTest. PASS 23/23, 628 assertions. Kiểm tra 10 thẻ OG ở môi trường HTTPS, escape tên, canonical theo slug, ảnh kích thước riêng, ảnh thiếu/hỏng, fallback và quyền public không session. Đã khôi phục danh sách trusted hosts tĩnh sau ca giả lập production để giữ cách ly giữa các test. Pint --test, git diff --check và route:list PASS.
PHP -S trên loopback với fixture giao dịch tự rollback ở toyota_testing. curl GET thực dùng User-Agent Meta, chạy hai đại lý A→B→A và hồ sơ theo ID. HTML 200 text/html UTF-8, private/no-store; redirect ID cũ 301 đúng slug. Ảnh đại lý 1200×630 trả 200 image/jpeg, public max-age=300 và nosniff; ảnh mặc định 1440×680 trả 200 image/png; robots.txt trả 200 text/plain. Kích thước OG khớp với ảnh tải. Không trộn metadata giữa A và B. Local HTTP có chín thẻ do bỏ secure_url. Không có thay đổi giao diện cần chụp Figma.
Baseline production ngày 28/12/2026 với facebookexternalhit/1.1 và GET thật. /dealers/1 và /dealers/10 trả 301 rồi slug trả 200 HTML, private/no-store, CF-Cache-Status DYNAMIC. Ray ID đích a711dcabac09831e-SIN và a711dcb00c4f3f77-SIN. /dealers/1/profile trả 200, Ray a711dcb24b05984f-SIN. Bản đang chạy chưa có Open Graph cả ba trang. /dealers/1/photo và /dealers/10/photo trả 404 HTML, không có cf-mitigated, Ray a711dcb4fc4efd3a-SIN và a711dcb7b83bfd2a-SIN. Ảnh fallback /competition/hero-desktop.png trả 200 image/png, max-age=14400, Ray a711dc125e33eb9d-SIN. /robots.txt trả 200 text/plain, nhóm * cho phép đường dẫn, không có nhóm cấm facebookexternalhit hoặc Zalo. Không gặp 403, 429, 5xx hoặc dấu hiệu challenge trong các mẫu. Chưa deploy endpoint mới.

## Những lỗi còn tồn tại
Chưa xác nhận được User-Agent crawler Zalo từ tài liệu chính thức hoặc log crawler thực. Cần thử chia sẻ link trên Zalo và đối chiếu request log theo thời điểm để xác nhận end-to-end. Request curl với User-Agent Meta xác nhận phản hồi tại vị trí chạy, không đại diện IP crawler Meta.

## Task hoặc bước tiếp theo
Sau khi đưa source và cache route/view lên môi trường đích, chạy GET cho hai slug và URL ảnh mà HTML trả về.

```sh
base=https://congdongtoyota.otosaigon.com
ua='facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)'
for slug in toyota-an-suong toyota-binh-dinh; do
  curl -sSL -A "$ua" -D "$slug.headers" -o "$slug.html" "$base/$slug/"
  grep -E 'canonical|og:' "$slug.html"
  img=$(sed -n 's/.*property="og:image" content="\([^"]*\)".*/\1/p' "$slug.html" | head -n 1)
  if [ -n "$img" ]; then
    curl -sSL -A "$ua" -D "$slug-image.headers" -o "$slug-image" "$img"
  fi
done
curl -sSL -A "$ua" -D robots.headers "$base/robots.txt"
```

Hiện chưa có căn cứ đổi Cloudflare. Nếu có response bất thường, đối chiếu cf-ray, cf-mitigated, thời điểm, URL và dịch vụ/rule tại Security → Analytics → Events. Chỉ chỉnh rule đã xác định trên đúng hostname và đường dẫn GET/HEAD công khai cần chia sẻ, ưu tiên bot được xác minh hoặc nguồn crawler đã xác minh. Giữ log, tránh ngoại lệ theo User-Agent. Bot Fight Mode cơ bản không hỗ trợ Skip bằng custom WAF rule. Tham khảo [Ray ID](https://developers.cloudflare.com/fundamentals/reference/cloudflare-ray-id/) và [hướng dẫn Cloudflare về false positive](https://developers.cloudflare.com/bots/troubleshooting/false-positives/). Đối chiếu User-Agent theo [tài liệu Meta](https://developers.facebook.com/docs/sharing/webmasters/).
