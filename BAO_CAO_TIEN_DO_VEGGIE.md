# Báo cáo tiến độ đề tài Veggie

**Ngày rà soát và kiểm thử gần nhất:** 21/12/2026  
**Mốc báo cáo cuối:** 26/12/2026 (dự kiến)

**Tên đề tài đề xuất:** Xây dựng website bán thực phẩm trực tuyến Veggie tích hợp trợ lý tư vấn bán hàng. Hãy thay bằng tên đã đăng ký chính thức nếu khác.

## Tóm tắt để điền biểu mẫu

| Đợt báo cáo | Nội dung đề xuất |
|---|---|
| **14/11** | Khảo sát nghiệp vụ và xác định yêu cầu hệ thống; xác định tác nhân, chức năng; thiết kế Use Case, Class, Sequence và cơ sở dữ liệu; khởi tạo Laravel, cấu trúc dự án và khung giao diện. |
| **28/11** | Xây dựng tài khoản khách hàng, kích hoạt/khôi phục mật khẩu, hồ sơ và địa chỉ; hoàn thiện danh mục/sản phẩm, tìm kiếm/lọc, yêu thích và giỏ hàng; xây dựng khu vực quản trị sản phẩm, danh mục, tài khoản và phân quyền. |
| **12/12** | Xây dựng luồng đặt hàng COD/PayPal, kiểm tra tồn kho, quản lý trạng thái đơn; bổ sung liên hệ, đánh giá, thông báo, dashboard và trợ lý tư vấn; kiểm thử tích hợp các luồng chính. |
| **26/12** | Đến 21/12: đã rà soát và cải thiện luồng đặt hàng, thanh toán PayPal Sandbox, hủy đơn/hoàn tiền, tài khoản, liên hệ và đồng bộ trạng thái; chạy kiểm thử hồi quy, chuẩn bị mã nguồn và hướng dẫn cài đặt. Trước hạn: tiếp tục kiểm tra demo thực tế, đối chiếu minh chứng, hoàn thiện báo cáo, slide và kịch bản bảo vệ. |

Các ngày trong bảng là hạn báo cáo, nộp trước 17h00. Ngày 26/12 chưa đến tại thời điểm cập nhật 21/12; các nội dung còn lại là dự kiến, không phải xác nhận đã nộp hay nghiệm thu.

## Rà soát hiện trạng dự án

Dự án là ứng dụng Laravel 12 / PHP 8.2, giao diện Blade và Vite. Cấu trúc mã nguồn hiện có cả routes, controllers, models, migrations, seeders và giao diện cho phía khách hàng lẫn quản trị. Chưa xác nhận được bộ sơ đồ Use Case, Class và Sequence trong workspace hiện tại.

Các nhóm chức năng đã có triển khai trong mã nguồn:

- **Khách hàng:** đăng ký/kích hoạt, đăng nhập, quên và đặt lại mật khẩu, hồ sơ, đổi mật khẩu, địa chỉ giao hàng.
- **Mua sắm:** trang chủ, danh sách/lọc/tìm kiếm/chi tiết sản phẩm, giỏ hàng khách và thành viên, hợp nhất giỏ sau đăng nhập, yêu thích.
- **Giao dịch:** checkout, COD và PayPal, ghi nhận đơn/chi tiết/thanh toán, cập nhật tồn kho; theo dõi, hủy đơn và xác nhận đã nhận.
- **Tương tác:** liên hệ, đánh giá sản phẩm, hội thoại trợ lý Gemini và phản hồi dự phòng.
- **Quản trị:** đăng nhập, phân quyền theo vai trò, quản lý người dùng, danh mục, sản phẩm, đơn hàng, thông tin liên hệ, thông báo và dashboard thống kê.
- **Kiểm thử:** ngày 21/12/2026, `php artisan test --compact` đạt **100 bài, 698 assertions**; `node --test tests/js/*.test.cjs` đạt **5 bài**. Kiểm thử PayPal sử dụng phản hồi giả lập; kết quả không thay thế thử nghiệm Sandbox thực tế hoặc kiểm thử đồng thời trên MySQL.
- **Cập nhật gần đây:** bổ sung đồng bộ trạng thái đơn hàng, giỏ hàng, thông tin sản phẩm và một số danh sách quản trị bằng kiểm tra định kỳ, không tự tải lại trang; bổ sung bảo vệ quyền xem đơn, kiểm tra trạng thái tài khoản và các kiểm thử liên quan.

### Kết quả cập nhật ngày 15/12/2026

Đây là mốc ghi nhận lịch sử ngày 15/12; các nhận định chưa hoàn tất bên dưới không đại diện cho hiện trạng sau các thay đổi ngày 21/12.

- **Mã giảm giá:** phía quản trị có chức năng phát hành/ngừng mã theo thời hạn và số lượt; checkout đã có chọn hoặc nhập mã và tính toán phía máy chủ.
- **Địa chỉ giao hàng:** bổ sung các trường có cấu trúc cho phiên bản danh mục, mã/tên tỉnh, huyện, xã và địa chỉ chi tiết; đã chạy migration địa chỉ trên cơ sở dữ liệu dự án. Form tại tài khoản và checkout dùng chung luồng tải danh mục, kiểm tra quan hệ địa phương phía máy chủ và báo lỗi khi không tải được danh mục. Địa chỉ cũ được giữ lại, có thể sửa và xác nhận lại; bản chụp địa chỉ của đơn cũ được bảo toàn khi chỉnh sửa. Đã bổ sung khóa giao dịch để tránh xóa địa chỉ đang liên quan đến đơn vừa tạo.
- **Nguồn địa phương:** hỗ trợ cấu hình danh mục v1 ba cấp hoặc v2 tỉnh–phường/xã. Hiện giữ v2 như trước; **chưa lựa chọn nguồn ba cấp chính thức**, không coi v2 là đã đáp ứng yêu cầu quận/huyện. Đã kiểm tra API v2 thực tế bằng phiên thử nghiệm độc lập, nhận 34 tỉnh/thành; dữ liệu và tính khả dụng phụ thuộc nhà cung cấp.
- **Báo giá COD:** máy chủ tính lại tiền hàng, mã giảm giá và phí; kiểm tra dữ liệu/báo giá đã xác nhận trước khi ghi đơn. Nếu thông tin hoặc số tiền thay đổi, yêu cầu khách kiểm tra lại. Địa chỉ và mã được giữ lại để khách có thể báo giá lại.
- **Hủy đơn:** thao tác hủy và hoàn tồn được đặt trong transaction có khóa, ngăn hủy lặp; quản trị vẫn hủy được đơn đang xử lý. Hủy đơn PayPal đã thanh toán chưa thực hiện hoàn tiền tự động.
- **Giao diện:** đã tinh chỉnh các form địa chỉ và phần thanh toán theo hướng gọn, rõ ràng. JavaScript được kiểm tra bằng fixture; **chưa kiểm thử tương tác desktop/mobile bằng phiên khách thực**, nên chưa coi đó là minh chứng nghiệm thu đầy đủ.
- **Kiểm thử:** `php artisan test` đạt **34 bài, 222 assertions** ngày 15/12/2026. Đây là kết quả môi trường kiểm thử, không thay thế kiểm thử dịch vụ vận chuyển, thanh toán thật hoặc thử nghiệm đồng thời trên cơ sở dữ liệu triển khai.

**Tại ngày 15/12 — chưa hoàn tất / cần quyết định:** phí giao mặc định 15.000đ, chưa có bảng phí thực tế hoặc API báo giá; nguồn dữ liệu quận/huyện và cách tính phí chưa chốt. Tại mốc này, thiết kế PayPal và các sửa đổi liên hệ còn chờ triển khai; xem cập nhật hiện tại bên dưới.

### Tiến độ chuẩn bị mốc 26/12 — cập nhật đến 21/12/2026

**Đã triển khai và kiểm tra:**

- Rà soát luồng đặt hàng COD và PayPal, xác nhận/hủy đơn và hoàn tiền. Với PayPal Sandbox, hệ thống lưu thông tin đơn và giữ tồn trước khi capture; giao dịch chưa rõ kết quả được giữ để đối soát. Trạng thái hủy đơn và hoàn tiền được hiển thị riêng.
- Bổ sung kiểm tra quyền sở hữu đơn, ngăn hủy lặp, bảo vệ lịch sử đơn trước việc xóa sản phẩm, xác nhận hàng về kho khi admin hủy đơn đang xử lý và bước admin xác nhận đã thu tiền COD.
- Điều chỉnh liên hệ: lấy email người nhận từ bản ghi được chọn, cho phép khách liên hệ nhiều lần và làm rõ rằng máy chủ nhận gửi thư chưa đồng nghĩa khách đã nhận. Bổ sung trạng thái chờ khi gửi phản hồi.
- Cải thiện câu trả lời chatbot với lời chào/cảm ơn, hướng dẫn đặt hàng và thông tin giao hàng; khi dịch vụ AI không khả dụng có phản hồi dự phòng phù hợp.
- Đồng bộ định kỳ trạng thái đơn, giỏ hàng, giá/tồn sản phẩm và một số danh sách quản trị. Khi admin xác nhận đơn, trang chi tiết khách có thể tự hiện nút xác nhận đã nhận hàng mà không cần tải lại; hệ thống không tự xác nhận thay khách.
- Hoàn thiện hướng dẫn cài đặt và chuẩn bị gói mã nguồn bàn giao; đã kiểm tra migration, dữ liệu mẫu và đăng nhập mẫu trên SQLite thử nghiệm riêng. Gói không bao gồm cơ sở dữ liệu hiện tại, tệp cấu hình bí mật hoặc thư viện cài lại được.
- Kiểm thử tự động ngày 21/12: **100 bài Laravel / 698 assertions** và **5 bài JavaScript**, đều đạt.

**Cần thực hiện hoặc xác nhận trước hạn 26/12:**

- Demo các vai trò và luồng đặt hàng, xác nhận/hủy, trạng thái hoàn tiền trên trình duyệt; lưu ảnh hoặc video minh chứng. PayPal hiện chỉ hỗ trợ Sandbox, chưa xác nhận giao dịch tiền thật.
- Kiểm tra email thực tế với cấu hình SMTP phù hợp; dữ liệu `.env.example` dùng chế độ ghi log và không gửi thư thật.
- Kiểm tra cài đặt và cạnh tranh dữ liệu trên MySQL triển khai, thiết lập Laravel Scheduler nếu cần đối soát PayPal định kỳ; các kiểm thử tự động hiện dùng SQLite và dịch vụ PayPal giả lập.
- Rà soát phí vận chuyển và nguồn dữ liệu địa phương; hoàn thiện/đối chiếu sơ đồ, báo cáo, slide và kịch bản bảo vệ theo yêu cầu giảng viên. Chưa có đủ minh chứng để xác nhận các tài liệu này đã hoàn thành.

## Đánh giá theo bốn mốc

| Mốc | Cách báo cáo trung thực theo bằng chứng hiện tại |
|---|---|
| 14/11 | Nền tảng Laravel hiện có trong repository. Cần bổ sung sơ đồ đã nộp, ảnh giao diện/commit hoặc nhật ký làm việc để xác minh công việc phân tích, thiết kế tại mốc này. |
| 28/11 | Các chức năng khách hàng và quản trị nêu trên hiện có mã nguồn. Repository hiện tại không đủ xác nhận chính xác chức năng nào đã xong trước ngày 28/11; đối chiếu lịch sử commit và bản demo trước khi ghi trạng thái “đã hoàn thành”. |
| 12/12 | Cập nhật ngày 15/12 cho thấy đã có thêm kết quả checkout và kiểm thử nêu trên; cần đối chiếu minh chứng thời điểm 12/12 trước khi gán kết quả cho mốc này. |
| 26/12 | Đến ngày 21/12 đã có kết quả rà soát, sửa lỗi, kiểm thử và hướng dẫn cài đặt như mục trên. Còn dự kiến demo các vai trò, kiểm tra Sandbox/email và hoàn thiện minh chứng, báo cáo, slide trước hạn; chưa xác nhận đã nộp hoặc nghiệm thu. |

Không đủ dữ liệu để gán phần trăm hoàn thành đáng tin cậy hoặc khẳng định lịch sử tiến độ theo từng ngày chỉ dựa trên mã nguồn tại thời điểm hiện tại.

## Các vấn đề cần ưu tiên trước nghiệm thu

1. **PayPal và hoàn tiền:** đã có giữ tồn, bản chụp dữ liệu và đối soát; tích hợp chỉ cho phép Sandbox. Cần demo Sandbox, vận hành Scheduler khi cần và xử lý thủ công các giao dịch chưa rõ kết quả; chưa xác nhận an toàn cho giao dịch thật.
2. **Quyền và trạng thái đơn:** chi tiết đơn đã kiểm tra quyền sở hữu; hủy đơn và hoàn tồn có khóa, ngăn hủy lặp. Cần kiểm thử cạnh tranh trên MySQL triển khai và tiếp tục thống nhất cách xử lý các giá trị `canceled`/`cancelled` cũ.
3. **Địa chỉ và vận chuyển:** tiếp tục kiểm thử dữ liệu cũ, lựa chọn nguồn địa phương và xác định bảng phí/đơn vị vận chuyển thực tế; chưa có xác nhận tích hợp dịch vụ vận chuyển thật.
4. **Liên hệ và email:** các lỗi nhận nhầm email và không cho liên hệ lại đã được xử lý; vẫn cần kiểm tra gửi/nhận thực tế và theo dõi thư bị trả về. Chưa có xác nhận gửi email thực tế cho mọi trường hợp.
5. **Doanh thu và đánh giá:** cần thống nhất dashboard thể hiện tổng giá trị đơn hay doanh thu thực thu; đối chiếu điều kiện đánh giá sản phẩm với quy tắc nghiệp vụ trước nghiệm thu.
6. **Tài liệu:** đã có hướng dẫn cài đặt và gói mã nguồn sạch; cần bổ sung minh chứng, đối chiếu tên đề tài, sơ đồ, slide và yêu cầu báo cáo của giảng viên. Không đưa khóa dịch vụ hoặc dữ liệu cá nhân không cần thiết vào bản nộp.

## Minh chứng nên chuẩn bị

- Ảnh/chụp màn hình hoặc video ngắn cho từng luồng: đăng ký, tìm sản phẩm, giỏ hàng, checkout, đơn hàng và quản trị.
- Bảng kiểm thử ghi bước chạy, dữ liệu, kết quả mong đợi/thực tế và trạng thái đạt/chưa đạt.
- Danh sách test và kết quả gần nhất: ngày 21/12 có 100 bài Laravel đạt, 698 assertions và 5 bài JavaScript đạt. Cần lưu kết quả và bổ sung minh chứng trình duyệt thực, vận chuyển và PayPal Sandbox trước nghiệm thu.
- Sơ đồ đã đồng bộ với code cuối, hướng dẫn cài đặt, dữ liệu demo và danh sách giới hạn còn lại.

## Kết luận để trình bày

Đến ngày 21/12/2026, đề tài đã có các luồng nghiệp vụ chính ở phía khách hàng và quản trị; các nội dung rà soát, sửa lỗi, kiểm thử và đóng gói đã thực hiện được nêu ở trên. Trước mốc 26/12 cần tiếp tục demo, lưu minh chứng và hoàn thiện tài liệu bảo vệ; các tích hợp và môi trường chưa kiểm chứng không được trình bày là đã nghiệm thu. Không tự suy diễn tỷ lệ hoàn thành.
