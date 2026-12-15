# Báo cáo tiến độ đề tài Veggie

**Ngày rà soát mã nguồn:** 10/12/2026  
**Tên đề tài đề xuất:** Xây dựng website bán thực phẩm trực tuyến Veggie tích hợp trợ lý tư vấn bán hàng. Hãy thay bằng tên đã đăng ký chính thức nếu khác.

## Tóm tắt để điền biểu mẫu

| Đợt báo cáo | Nội dung đề xuất |
|---|---|
| **14/11** | Khảo sát nghiệp vụ và xác định yêu cầu hệ thống; xác định tác nhân, chức năng; thiết kế Use Case, Class, Sequence và cơ sở dữ liệu; khởi tạo Laravel, cấu trúc dự án và khung giao diện. |
| **28/11** | Xây dựng tài khoản khách hàng, kích hoạt/khôi phục mật khẩu, hồ sơ và địa chỉ; hoàn thiện danh mục/sản phẩm, tìm kiếm/lọc, yêu thích và giỏ hàng; xây dựng khu vực quản trị sản phẩm, danh mục, tài khoản và phân quyền. |
| **12/12** | Hoàn thiện luồng đặt hàng COD/PayPal, kiểm tra tồn kho, quản lý trạng thái đơn; bổ sung liên hệ, đánh giá, thông báo, dashboard và trợ lý tư vấn; kiểm thử tích hợp các luồng chính. |
| **26/12** | Kiểm thử hồi quy và phân quyền; sửa lỗi tồn kho/thanh toán/đơn hàng; hoàn thiện giao diện, tài liệu cài đặt và sử dụng, dữ liệu demo, báo cáo, slide và kịch bản bảo vệ. |

Các ngày trong bảng là hạn báo cáo, nộp trước 17h00. Nội dung mô tả giai đoạn theo kế hoạch; không nên ghi là đã hoàn thành nếu chưa có minh chứng tại thời điểm nộp.

## Rà soát hiện trạng dự án

Dự án là ứng dụng Laravel 12 / PHP 8.2, giao diện Blade và Vite. Cấu trúc mã nguồn hiện có cả routes, controllers, models, migrations, seeders và giao diện cho phía khách hàng lẫn quản trị. Thư mục gốc có sơ đồ Use Case, Class và Sequence cho nhiều nghiệp vụ.

Các nhóm chức năng đã có triển khai trong mã nguồn:

- **Khách hàng:** đăng ký/kích hoạt, đăng nhập, quên và đặt lại mật khẩu, hồ sơ, đổi mật khẩu, địa chỉ giao hàng.
- **Mua sắm:** trang chủ, danh sách/lọc/tìm kiếm/chi tiết sản phẩm, giỏ hàng khách và thành viên, hợp nhất giỏ sau đăng nhập, yêu thích.
- **Giao dịch:** checkout, COD và PayPal, ghi nhận đơn/chi tiết/thanh toán, cập nhật tồn kho; theo dõi, hủy đơn và xác nhận đã nhận.
- **Tương tác:** liên hệ, đánh giá sản phẩm, hội thoại trợ lý Gemini và phản hồi dự phòng.
- **Quản trị:** đăng nhập, phân quyền theo vai trò, quản lý người dùng, danh mục, sản phẩm, đơn hàng, thông tin liên hệ, thông báo và dashboard thống kê.
- **Kiểm thử:** hiện có 5 feature test files: quản lý tài khoản quản trị, giỏ hàng/tồn kho, chatbot, checkout/địa chỉ trả về và doanh thu dashboard.
- **Cập nhật gần đây:** mã nguồn có LiveUpdateController và route `/admin/live-update`; có kiểm thử checkout trả về trang checkout sau khi thêm địa chỉ; có màn hình chỉnh sửa sản phẩm và cập nhật vai trò quản trị.

## Đánh giá theo bốn mốc

| Mốc | Cách báo cáo trung thực theo bằng chứng hiện tại |
|---|---|
| 14/11 | Có cơ sở để báo cáo phần phân tích/thiết kế vì bộ sơ đồ và nền tảng Laravel hiện diện trong repository. Để chứng minh đúng mốc lịch sử, đính kèm sơ đồ đã nộp, ảnh giao diện/commit hoặc nhật ký làm việc thời điểm đó. |
| 28/11 | Các chức năng khách hàng và quản trị nêu trên hiện có mã nguồn. Repository hiện tại không đủ xác nhận chính xác chức năng nào đã xong trước ngày 28/11; đối chiếu lịch sử commit và bản demo trước khi ghi trạng thái “đã hoàn thành”. |
| 12/12 | Đây là mốc kế tiếp sau ngày rà soát. Nên báo cáo là giai đoạn hoàn thiện tích hợp và kiểm thử, kèm checklist chức năng đã chạy; ưu tiên chốt checkout, quyền truy cập, trạng thái đơn và PayPal. |
| 26/12 | Giai đoạn dự kiến dành cho hồi quy, sửa lỗi, tài liệu và bảo vệ. Chỉ xác nhận hoàn thành sau khi chạy lại kiểm thử, demo được các vai trò và lưu minh chứng/bản chốt. |

Không đủ dữ liệu để gán phần trăm hoàn thành đáng tin cậy hoặc khẳng định lịch sử tiến độ theo từng ngày chỉ dựa trên mã nguồn tại thời điểm hiện tại.

## Các vấn đề cần ưu tiên trước nghiệm thu

1. **PayPal:** `CheckoutController::placeOrderPaypal` chuyển vào tạo đơn; mã hiện đọc `transactionID` từ request và lưu trạng thái thanh toán `completed`. Cần xác minh/capture giao dịch tại máy chủ, đối chiếu số tiền/tiền tệ và chống dùng lại giao dịch trước khi xác nhận đã thanh toán.
2. **Quyền xem đơn hàng:** `Clients\OrderController::ShowOrders` truy vấn đơn theo ID mà chưa ràng buộc `user_id` tài khoản đang đăng nhập. Cần giới hạn quyền sở hữu hoặc policy.
3. **Địa chỉ checkout:** `getAddress` lọc theo chủ sở hữu, nhưng luồng `createOrder` lấy `address_id` từ request để gán đơn. Cần xác thực địa chỉ thuộc người đặt ngay tại lúc tạo đơn.
4. **Hủy đơn/hoàn tồn:** cả luồng khách và quản trị cần bảo đảm chuyển trạng thái cùng hoàn tồn nằm trong transaction có khóa; chặn hủy lặp để không cộng kho nhiều lần.
5. **Trạng thái:** mã dùng đồng thời `canceled` và `cancelled`; chuẩn hóa enum/giá trị và điều kiện chuyển trạng thái.
6. **Đánh giá:** API kiểm tra dữ liệu đầu vào; cần xác nhận tại server điều kiện đã mua/đã nhận hàng và tránh gửi nhiều đánh giá nếu đó là quy tắc nghiệp vụ.
7. **Liên hệ quản trị:** `routes/admin.php` khai báo route gọi `ContactController::confirm`; trong controller hiện có, chưa thấy phương thức `confirm`. Kiểm tra nút/giao diện tương ứng để tránh lỗi khi gọi.
8. **Doanh thu:** dashboard loại đơn hủy nhưng có thể cộng đơn chưa thanh toán/chưa hoàn tất. Cần thống nhất chỉ số là doanh thu thực thu hay tổng giá trị đơn và điều chỉnh điều kiện/nhãn.
9. **Tài liệu và cấu hình:** README ứng dụng còn nội dung mẫu Laravel; hoàn thiện hướng dẫn cài đặt, migrate/seed, mail, PayPal, Gemini, tài khoản demo. Không đưa secret thật vào tài liệu.

## Minh chứng nên chuẩn bị

- Ảnh/chụp màn hình hoặc video ngắn cho từng luồng: đăng ký, tìm sản phẩm, giỏ hàng, checkout, đơn hàng và quản trị.
- Bảng kiểm thử ghi bước chạy, dữ liệu, kết quả mong đợi/thực tế và trạng thái đạt/chưa đạt.
- Danh sách test hiện có và kết quả chạy gần nhất. Chưa chạy lại test trong lần rà soát ngày 10/12 này, vì vậy không dùng kết quả 12 test/95 assertions của lần rà soát trước như trạng thái hiện tại.
- Sơ đồ đã đồng bộ với code cuối, hướng dẫn cài đặt, dữ liệu demo và danh sách giới hạn còn lại.

## Kết luận để trình bày

Đề tài đã có nền tảng và nhiều luồng nghiệp vụ chính được triển khai ở cả phía khách hàng và quản trị. Giai đoạn trước mắt là hoàn thiện an toàn checkout/thanh toán và quy trình đơn hàng, xác nhận các route/controller còn lệch, sau đó chạy kiểm thử tích hợp và chuẩn bị tài liệu bảo vệ. Trình bày tiến độ theo sản phẩm bàn giao và minh chứng, không tự suy diễn tỷ lệ hoàn thành.
