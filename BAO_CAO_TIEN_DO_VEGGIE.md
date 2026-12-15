# Báo cáo tiến độ đề tài Veggie

**Ngày rà soát mã nguồn:** 10/12/2026  
**Cập nhật tiến độ:** 15/12/2026

**Tên đề tài đề xuất:** Xây dựng website bán thực phẩm trực tuyến Veggie tích hợp trợ lý tư vấn bán hàng. Hãy thay bằng tên đã đăng ký chính thức nếu khác.

## Tóm tắt để điền biểu mẫu

| Đợt báo cáo | Nội dung đề xuất |
|---|---|
| **14/11** | Khảo sát nghiệp vụ và xác định yêu cầu hệ thống; xác định tác nhân, chức năng; thiết kế Use Case, Class, Sequence và cơ sở dữ liệu; khởi tạo Laravel, cấu trúc dự án và khung giao diện. |
| **28/11** | Xây dựng tài khoản khách hàng, kích hoạt/khôi phục mật khẩu, hồ sơ và địa chỉ; hoàn thiện danh mục/sản phẩm, tìm kiếm/lọc, yêu thích và giỏ hàng; xây dựng khu vực quản trị sản phẩm, danh mục, tài khoản và phân quyền. |
| **12/12** | Xây dựng luồng đặt hàng COD/PayPal, kiểm tra tồn kho, quản lý trạng thái đơn; bổ sung liên hệ, đánh giá, thông báo, dashboard và trợ lý tư vấn; kiểm thử tích hợp các luồng chính. |
| **26/12** | Kiểm thử hồi quy và phân quyền; sửa lỗi tồn kho/thanh toán/đơn hàng; hoàn thiện giao diện, tài liệu cài đặt và sử dụng, dữ liệu demo, báo cáo, slide và kịch bản bảo vệ. |

Các ngày trong bảng là hạn báo cáo, nộp trước 17h00. Nội dung mô tả giai đoạn theo kế hoạch; không nên ghi là đã hoàn thành nếu chưa có minh chứng tại thời điểm nộp.

## Rà soát hiện trạng dự án

Dự án là ứng dụng Laravel 12 / PHP 8.2, giao diện Blade và Vite. Cấu trúc mã nguồn hiện có cả routes, controllers, models, migrations, seeders và giao diện cho phía khách hàng lẫn quản trị. Chưa xác nhận được bộ sơ đồ Use Case, Class và Sequence trong workspace hiện tại.

Các nhóm chức năng đã có triển khai trong mã nguồn:

- **Khách hàng:** đăng ký/kích hoạt, đăng nhập, quên và đặt lại mật khẩu, hồ sơ, đổi mật khẩu, địa chỉ giao hàng.
- **Mua sắm:** trang chủ, danh sách/lọc/tìm kiếm/chi tiết sản phẩm, giỏ hàng khách và thành viên, hợp nhất giỏ sau đăng nhập, yêu thích.
- **Giao dịch:** checkout, COD và PayPal, ghi nhận đơn/chi tiết/thanh toán, cập nhật tồn kho; theo dõi, hủy đơn và xác nhận đã nhận.
- **Tương tác:** liên hệ, đánh giá sản phẩm, hội thoại trợ lý Gemini và phản hồi dự phòng.
- **Quản trị:** đăng nhập, phân quyền theo vai trò, quản lý người dùng, danh mục, sản phẩm, đơn hàng, thông tin liên hệ, thông báo và dashboard thống kê.
- **Kiểm thử:** có các bài kiểm thử tính năng cho quản lý tài khoản quản trị, giỏ hàng/tồn kho, chatbot, địa chỉ, báo giá checkout, hủy đơn và doanh thu dashboard. Lần chạy ngày 15/12/2026: **34 bài đạt, 222 assertions**.
- **Cập nhật gần đây:** có LiveUpdateController và route `/admin/live-update`; form địa chỉ trong tài khoản và checkout đã được đồng bộ, có API trung gian cho danh mục địa phương, và có kiểm thử quay lại checkout sau khi thêm địa chỉ.

### Kết quả cập nhật ngày 15/12/2026

- **Mã giảm giá:** phía quản trị có chức năng phát hành/ngừng mã theo thời hạn và số lượt; checkout đã có chọn hoặc nhập mã và tính toán phía máy chủ.
- **Địa chỉ giao hàng:** bổ sung các trường có cấu trúc cho phiên bản danh mục, mã/tên tỉnh, huyện, xã và địa chỉ chi tiết; đã chạy migration địa chỉ trên cơ sở dữ liệu dự án. Form tại tài khoản và checkout dùng chung luồng tải danh mục, kiểm tra quan hệ địa phương phía máy chủ và báo lỗi khi không tải được danh mục. Địa chỉ cũ được giữ lại, có thể sửa và xác nhận lại; bản chụp địa chỉ của đơn cũ được bảo toàn khi chỉnh sửa. Đã bổ sung khóa giao dịch để tránh xóa địa chỉ đang liên quan đến đơn vừa tạo.
- **Nguồn địa phương:** hỗ trợ cấu hình danh mục v1 ba cấp hoặc v2 tỉnh–phường/xã. Hiện giữ v2 như trước; **chưa lựa chọn nguồn ba cấp chính thức**, không coi v2 là đã đáp ứng yêu cầu quận/huyện. Đã kiểm tra API v2 thực tế bằng phiên thử nghiệm độc lập, nhận 34 tỉnh/thành; dữ liệu và tính khả dụng phụ thuộc nhà cung cấp.
- **Báo giá COD:** máy chủ tính lại tiền hàng, mã giảm giá và phí; kiểm tra dữ liệu/báo giá đã xác nhận trước khi ghi đơn. Nếu thông tin hoặc số tiền thay đổi, yêu cầu khách kiểm tra lại. Địa chỉ và mã được giữ lại để khách có thể báo giá lại.
- **Hủy đơn:** thao tác hủy và hoàn tồn được đặt trong transaction có khóa, ngăn hủy lặp; quản trị vẫn hủy được đơn đang xử lý. Hủy đơn PayPal đã thanh toán chưa thực hiện hoàn tiền tự động.
- **Giao diện:** đã tinh chỉnh các form địa chỉ và phần thanh toán theo hướng gọn, rõ ràng. JavaScript được kiểm tra bằng fixture; **chưa kiểm thử tương tác desktop/mobile bằng phiên khách thực**, nên chưa coi đó là minh chứng nghiệm thu đầy đủ.
- **Kiểm thử:** `php artisan test` đạt **34 bài, 222 assertions** ngày 15/12/2026. Đây là kết quả môi trường kiểm thử, không thay thế kiểm thử dịch vụ vận chuyển, thanh toán thật hoặc thử nghiệm đồng thời trên cơ sở dữ liệu triển khai.

**Chưa hoàn tất / cần quyết định:** phí giao hiện vẫn mặc định 15.000đ, chưa có bảng phí thực tế hoặc API báo giá; cần chốt nguồn dữ liệu quận/huyện và cách tính phí. Luồng PayPal chưa được tái thiết kế để giữ đơn/đối soát khi thu tiền thành công nhưng tạo đơn thất bại. Phần liên hệ đã được rà soát và có đề xuất sửa, nhưng chưa triển khai các sửa đổi đó.

## Đánh giá theo bốn mốc

| Mốc | Cách báo cáo trung thực theo bằng chứng hiện tại |
|---|---|
| 14/11 | Nền tảng Laravel hiện có trong repository. Cần bổ sung sơ đồ đã nộp, ảnh giao diện/commit hoặc nhật ký làm việc để xác minh công việc phân tích, thiết kế tại mốc này. |
| 28/11 | Các chức năng khách hàng và quản trị nêu trên hiện có mã nguồn. Repository hiện tại không đủ xác nhận chính xác chức năng nào đã xong trước ngày 28/11; đối chiếu lịch sử commit và bản demo trước khi ghi trạng thái “đã hoàn thành”. |
| 12/12 | Mốc kế tiếp tính theo lần rà soát ngày 10/12. Cập nhật ngày 15/12 cho thấy đã có thêm kết quả checkout và kiểm thử nêu trên; cần đối chiếu minh chứng thời điểm 12/12 trước khi gán kết quả cho mốc này. PayPal và quy trình đơn hàng vẫn cần hoàn thiện. |
| 26/12 | Giai đoạn dự kiến dành cho hồi quy, sửa lỗi, tài liệu và bảo vệ. Chỉ xác nhận hoàn thành sau khi chạy lại kiểm thử, demo được các vai trò và lưu minh chứng/bản chốt. |

Không đủ dữ liệu để gán phần trăm hoàn thành đáng tin cậy hoặc khẳng định lịch sử tiến độ theo từng ngày chỉ dựa trên mã nguồn tại thời điểm hiện tại.

## Các vấn đề cần ưu tiên trước nghiệm thu

1. **PayPal:** đã có bước máy chủ xác minh trạng thái, mã giao dịch và số tiền; tuy nhiên giao diện vẫn capture trước khi đơn được ghi. Cần cơ chế giữ đơn, idempotency, phục hồi và đối soát khi thu tiền thành công nhưng ghi đơn thất bại; chưa xác nhận an toàn cho giao dịch thật.
2. **Quyền xem đơn hàng:** `Clients\OrderController::ShowOrders` truy vấn đơn theo ID mà chưa ràng buộc `user_id` tài khoản đang đăng nhập. Cần giới hạn quyền sở hữu hoặc policy.
3. **Địa chỉ checkout:** hiện đã kiểm tra địa chỉ thuộc người đặt khi báo giá và tạo đơn; cần tiếp tục kiểm thử tích hợp với dữ liệu cũ, bộ địa phương được chọn và đơn vị vận chuyển thực tế.
4. **Hủy đơn/hoàn tồn:** đã bổ sung transaction và khóa để ngăn hủy lặp; cần kiểm thử đồng thời trên cơ sở dữ liệu triển khai và xây dựng quy trình hoàn tiền khi hủy đơn PayPal đã thanh toán.
5. **Trạng thái:** mã dùng đồng thời `canceled` và `cancelled`; chuẩn hóa enum/giá trị và điều kiện chuyển trạng thái.
6. **Đánh giá:** API kiểm tra dữ liệu đầu vào; cần xác nhận tại server điều kiện đã mua/đã nhận hàng và tránh gửi nhiều đánh giá nếu đó là quy tắc nghiệp vụ.
7. **Liên hệ quản trị:** rà soát cho thấy nguy cơ chọn nhầm người nhận do dữ liệu jQuery bị cache, máy chủ nhận email từ trình duyệt, ràng buộc email/số điện thoại duy nhất và chưa lưu lịch sử phản hồi. Những đề xuất này **chưa được sửa hoặc kiểm thử gửi email thực**; cần kiểm tra cả route xác nhận liên hệ trước nghiệm thu.
8. **Doanh thu:** dashboard loại đơn hủy nhưng có thể cộng đơn chưa thanh toán/chưa hoàn tất. Cần thống nhất chỉ số là doanh thu thực thu hay tổng giá trị đơn và điều chỉnh điều kiện/nhãn.
9. **Tài liệu và cấu hình:** README ứng dụng còn nội dung mẫu Laravel; hoàn thiện hướng dẫn cài đặt, migrate/seed, mail, PayPal, Gemini, tài khoản demo. Không đưa secret thật vào tài liệu.

## Minh chứng nên chuẩn bị

- Ảnh/chụp màn hình hoặc video ngắn cho từng luồng: đăng ký, tìm sản phẩm, giỏ hàng, checkout, đơn hàng và quản trị.
- Bảng kiểm thử ghi bước chạy, dữ liệu, kết quả mong đợi/thực tế và trạng thái đạt/chưa đạt.
- Danh sách test và kết quả chạy gần nhất: ngày 15/12 có 34 bài đạt, 222 assertions. Cần lưu kết quả kiểm thử và bổ sung minh chứng trình duyệt thực, vận chuyển và PayPal Sandbox trước khi nghiệm thu các phần đó.
- Sơ đồ đã đồng bộ với code cuối, hướng dẫn cài đặt, dữ liệu demo và danh sách giới hạn còn lại.

## Kết luận để trình bày

Đề tài đã có nền tảng và nhiều luồng nghiệp vụ chính được triển khai ở cả phía khách hàng và quản trị. Giai đoạn trước mắt là hoàn thiện an toàn checkout/thanh toán và quy trình đơn hàng, xác nhận các route/controller còn lệch, sau đó chạy kiểm thử tích hợp và chuẩn bị tài liệu bảo vệ. Trình bày tiến độ theo sản phẩm bàn giao và minh chứng, không tự suy diễn tỷ lệ hoàn thành.
