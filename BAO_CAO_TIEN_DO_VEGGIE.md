# BÁO CÁO TIẾN ĐỘ VÀ NỘI DUNG VẤN ĐÁP

**Sinh viên:** Châu Hoàng Khanh  
**Mã sinh viên:** 236768  
**Lớp:** DH23TIN08  
**Đề tài:** Hệ thống quản lý bán hàng Broccoli (Website bán thực phẩm trực tuyến)  
**Cập nhật:** 23/12/2026

Tài liệu gồm nội dung cho từng mốc báo cáo và phần giải thích để chuẩn bị vấn đáp. Các mốc 14/11, 28/11 và 12/12 dựa trên nội dung sinh viên đã cung cấp. Các ngày trong giai đoạn cuối dựa trên báo cáo hiện có, lịch sử ghi nhận mã nguồn và kết quả kiểm thử; ngày ghi nhận thay đổi không nhất thiết là ngày bắt đầu thực hiện.

## I. Tiến độ theo từng mốc báo cáo

### Ngày 14/11/2026 — Khảo sát, phân tích và thiết kế

**Đã báo cáo:**

- Khảo sát quy trình mua hàng, quản lý sản phẩm, xử lý đơn hàng và hỗ trợ khách hàng.
- Xác định các tác nhân: khách vãng lai, khách hàng, nhân viên và quản trị viên; mô tả quyền và phạm vi chức năng.
- Xác định yêu cầu chức năng, phi chức năng, phạm vi thanh toán COD/PayPal và trợ lý bán hàng.
- Hoàn thiện Use Case tổng quát, Use Case khách hàng/quản trị, Class và Sequence cho các luồng chính.
- Thiết kế cơ sở dữ liệu cho tài khoản, vai trò, quyền, sản phẩm, giỏ hàng, đơn hàng và các chức năng tương tác.
- Thiết lập Laravel, cấu trúc MVC, migrations, seeders và khung giao diện.

**Cách thực hiện để trình bày khi vấn đáp:**

1. Xác định quy trình: khách xem sản phẩm → thêm vào giỏ → nhập/chọn địa chỉ → đặt hàng → quản trị xử lý đơn → khách theo dõi và xác nhận nhận hàng.
2. Phân chia chức năng theo tác nhân. Ví dụ: khách vãng lai xem sản phẩm; khách hàng đặt hàng; nhân viên và quản trị thao tác trong phần quản lý theo quyền được cấp.
3. Từ chức năng, xác định các thực thể và quan hệ: một danh mục có nhiều sản phẩm; một đơn có nhiều dòng chi tiết; mỗi dòng chi tiết gắn với một sản phẩm.
4. Dùng migration để mô tả cấu trúc bảng và seeders để tạo dữ liệu ban đầu. Áp dụng MVC: route nhận yêu cầu, controller xử lý, model thao tác dữ liệu và Blade hiển thị giao diện.

### Ngày 28/11/2026 — Xây dựng tài khoản, sản phẩm và giỏ hàng

**Đã báo cáo:**

- Hoàn thiện đăng ký, kích hoạt email, đăng nhập/đăng xuất, quên và đặt lại mật khẩu.
- Hoàn thiện hồ sơ, đổi mật khẩu và quản lý địa chỉ giao hàng.
- Xây dựng trang chủ, danh sách, lọc, tìm kiếm, chi tiết và sản phẩm liên quan.
- Hoàn thiện yêu thích; thêm, sửa số lượng, xóa và xem giỏ hàng.
- Xử lý giỏ khách vãng lai, giỏ tài khoản và hợp nhất giỏ sau đăng nhập; kiểm tra tồn kho và dữ liệu số lượng.
- Xây dựng đăng nhập quản trị, phân quyền cơ bản, quản lý danh mục và sản phẩm/ảnh/tồn kho.

**Cách thực hiện để trình bày khi vấn đáp:**

1. Các biểu mẫu gửi dữ liệu đến Laravel để xác thực; tài khoản và địa chỉ được lưu trong cơ sở dữ liệu. Chức năng gửi email cần được kiểm tra thêm bằng cấu hình email thực tế.
2. Sản phẩm được lấy từ cơ sở dữ liệu để hiển thị; chức năng tìm kiếm và lọc xây dựng truy vấn theo dữ liệu khách nhập/chọn.
3. Giỏ của khách vãng lai được lưu theo phiên; sau khi đăng nhập, hệ thống hợp nhất dữ liệu với giỏ của tài khoản và kiểm tra số lượng theo tồn kho.
4. Phía quản trị dùng tài khoản và quyền để giới hạn thao tác; dữ liệu danh mục, sản phẩm và tồn kho được cập nhật qua các form quản lý.

### Ngày 12/12/2026 — Xây dựng chức năng mua hàng và quản lý

**Đã báo cáo:**

- Hoàn thiện luồng đặt hàng COD/PayPal, kiểm tra tồn kho và quản lý trạng thái đơn hàng.
- Bổ sung liên hệ, đánh giá, thông báo, dashboard và trợ lý tư vấn.
- Kiểm thử tích hợp các luồng chính.

**Cách thực hiện để trình bày khi vấn đáp:**

1. Tại trang thanh toán, khách chọn địa chỉ, phương thức thanh toán và kiểm tra thông tin đơn hàng.
2. Máy chủ kiểm tra lại giỏ hàng, số lượng, địa chỉ và số tiền trước khi ghi nhận đơn; không chỉ dựa vào giá trị hiển thị trên trình duyệt.
3. Đơn hàng và chi tiết đơn được lưu để khách theo dõi; quản trị cập nhật trạng thái theo quy trình xử lý.
4. Xây dựng form liên hệ và đánh giá, bảng thống kê quản trị, cùng trợ lý tư vấn. Các chức năng này tiếp tục được rà soát và điều chỉnh ở giai đoạn sau.

### Ngày 26/12/2026 — Rà soát, sửa lỗi và kiểm thử

**Nội dung có thể điền vào bảng tiến độ — kết quả đã ghi nhận đến 23/12:**

- Rà soát các luồng giỏ hàng, đặt hàng, thanh toán COD/PayPal Sandbox, quản lý đơn hàng, tồn kho và phân quyền.
- Điều chỉnh chức năng mã giảm giá: khách hàng có thể chọn hoặc nhập mã trong cùng khu vực thanh toán; sửa lỗi kiểm tra thời gian hiệu lực của mã.
- Sửa lỗi thông báo yêu thích; bổ sung kiểm tra tồn kho âm, email quản trị, tìm kiếm và điều kiện đánh giá sản phẩm.
- Điều chỉnh hiển thị số lượng tồn cạnh tên sản phẩm; bổ sung kiểm thử cho các chức năng đã sửa.
- Ngày 23/12, chạy kiểm thử hồi quy: 118 bài Laravel, 887 assertions và 8 bài JavaScript đều đạt.

**Công việc dự kiến trước mốc báo cáo:**

- Trình diễn lại các luồng chính; kiểm tra PayPal Sandbox, email và môi trường MySQL, lưu hình ảnh minh chứng.
- Đối chiếu báo cáo, sơ đồ, slide và hướng dẫn cài đặt; kiểm tra lại gói mã nguồn bàn giao.

## II. Chi tiết những ngày ghi nhận công việc ở giai đoạn cuối

### Ngày 15/12/2026 — Mã giảm giá, địa chỉ và báo giá

**Làm gì:**

- Bổ sung quản lý mã giảm giá; khách có thể chọn hoặc nhập mã tại trang thanh toán.
- Điều chỉnh địa chỉ giao hàng, báo giá đặt hàng và xử lý hủy đơn.

**Làm như thế nào:**

- Quản trị tạo mã với loại giảm theo số tiền hoặc phần trăm, thời gian áp dụng và giới hạn lượt dùng. Máy chủ kiểm tra điều kiện trước khi tính giảm giá.
- Địa chỉ được lưu với thông tin địa phương và địa chỉ chi tiết; form lấy dữ liệu địa phương và kiểm tra thông tin gửi lên.
- Máy chủ tính lại tiền hàng, phí giao hàng và mức giảm; kiểm tra dữ liệu và báo giá trước khi ghi nhận đơn.
- Khi hủy đơn, hệ thống xử lý cập nhật trạng thái và hoàn tồn trong giao dịch cơ sở dữ liệu để hạn chế thao tác lặp.

### Ngày 16/12/2026 — Thanh toán PayPal và hoàn tiền

**Làm gì:**

- Tiếp tục điều chỉnh luồng PayPal Sandbox, hủy đơn và theo dõi hoàn tiền.

**Làm như thế nào:**

- Lưu thông tin lần thanh toán để theo dõi trạng thái xử lý và hỗ trợ đối soát khi kết quả chưa rõ.
- Với đơn đã thanh toán cần hoàn tiền, hệ thống ghi nhận trạng thái hoàn tiền riêng với trạng thái đơn hàng.
- Bổ sung kiểm thử cho các trường hợp thanh toán và hủy đơn. Đây là môi trường Sandbox, không khẳng định đã xử lý giao dịch tiền thật.

### Ngày 21/12/2026 — Đồng bộ dữ liệu và bảo vệ đơn hàng

**Làm gì:**

- Rà soát quyền xem đơn, hủy đơn và bảo vệ lịch sử sản phẩm trong đơn.
- Điều chỉnh liên hệ, trợ lý tư vấn và cập nhật trạng thái trên giao diện.

**Làm như thế nào:**

- Kiểm tra quyền sở hữu trước khi khách xem đơn; sử dụng giao dịch và khóa dữ liệu trong những thao tác cần kiểm soát đồng thời.
- Không cho xóa sản phẩm còn được tham chiếu trong chi tiết đơn hàng, nhằm giữ lịch sử đơn.
- Giao diện định kỳ gửi yêu cầu lấy trạng thái mới cho đơn hàng, giỏ hàng, sản phẩm và một số danh sách quản trị, không cần người dùng tự tải lại trang.
- Điều chỉnh luồng phản hồi liên hệ và bổ sung câu trả lời dự phòng khi dịch vụ trợ lý không khả dụng.

### Ngày 22/12/2026 — Sửa lỗi mã giảm giá và kiểm tra đầu vào

**Làm gì:**

- Kiểm tra lại mã giảm giá, yêu thích, đánh giá, tồn kho, email quản trị và tìm kiếm.
- Điều chỉnh cách hiển thị số lượng tồn cạnh tên sản phẩm.

**Làm như thế nào:**

- Thống nhất so sánh thời điểm bắt đầu/kết thúc mã theo giờ Việt Nam; kiểm tra mã đang hoạt động, còn hạn và còn lượt trước khi áp dụng.
- Cho khách chọn mã có sẵn hoặc tự nhập mã trong cùng khu vực thanh toán; máy chủ vẫn kiểm tra lại mã và tính số tiền giảm.
- Chỉ hiển thị thông báo yêu thích thành công sau khi nhận xác nhận lưu từ máy chủ.
- Không cho lưu tồn kho âm; kiểm tra email quản trị và kiểu dữ liệu tìm kiếm. Chỉ cho đánh giá sản phẩm trong đơn đã hoàn thành, không đánh giá trùng và giới hạn nội dung.

### Ngày 23/12/2026 — Kiểm thử hồi quy và tổng hợp báo cáo

**Làm gì:**

- Chạy lại bộ kiểm thử tự động và tổng hợp nội dung tiến độ theo hiện trạng.

**Làm như thế nào:**

- Chạy bộ kiểm thử Laravel: 118 bài đạt, tổng cộng 887 assertions.
- Chạy bộ kiểm thử JavaScript: 8/8 bài đạt.
- Ghi nhận phạm vi kiểm thử: Laravel dùng SQLite trong bộ nhớ; một số dịch vụ như PayPal và Gemini dùng phản hồi giả lập. Cần kiểm tra thêm môi trường tích hợp thực tế và MySQL.

## III. Câu hỏi vấn đáp tham khảo

**1. Vì sao hệ thống dùng mô hình MVC?**

Em sử dụng MVC để phân chia trách nhiệm: model làm việc với dữ liệu, view hiển thị giao diện, controller tiếp nhận và xử lý yêu cầu. Cách tổ chức này giúp dễ bảo trì và kiểm tra từng phần hơn.

**2. Khi đặt hàng, vì sao phải tính lại tiền ở máy chủ?**

Vì dữ liệu hiển thị trên trình duyệt có thể thay đổi hoặc không còn mới. Máy chủ lấy lại dữ liệu sản phẩm, số lượng, địa chỉ và mã giảm giá để kiểm tra và tính tiền trước khi ghi đơn.

**3. Mã giảm giá được kiểm tra như thế nào?**

Hệ thống tìm mã người dùng chọn hoặc nhập, kiểm tra trạng thái, thời gian bắt đầu/kết thúc và số lượt còn lại. Mức giảm được tính theo số tiền hoặc phần trăm và không vượt quá tiền hàng.

**4. Vì sao có chức năng khóa dữ liệu khi đặt hoặc hủy đơn?**

Nhiều thao tác có thể cùng lúc thay đổi tồn kho hoặc đơn hàng. Giao dịch và khóa bản ghi giúp hạn chế cập nhật trùng, giảm rủi ro sai số lượng. Tuy nhiên, cần tiếp tục kiểm thử đồng thời trên MySQL của môi trường triển khai.

**5. Ai được đánh giá sản phẩm?**

Khách hàng có đơn đã hoàn thành chứa sản phẩm đó mới được đánh giá; hệ thống kiểm tra để không gửi đánh giá trùng và giới hạn nội dung.

**6. PayPal trong đề tài đã dùng tiền thật chưa?**

Chưa. Tích hợp hiện giới hạn ở PayPal Sandbox. Các bài kiểm thử tự động có dùng phản hồi giả lập; cần trình diễn và kiểm tra riêng bằng tài khoản Sandbox.

**7. Vì sao không xóa sản phẩm đã có trong đơn?**

Chi tiết đơn tham chiếu đến sản phẩm. Việc hạn chế xóa giúp giữ dữ liệu lịch sử và tránh làm mất liên kết của đơn hàng đã phát sinh.

**8. Kết quả kiểm thử chứng minh điều gì?**

Ngày 23/12, 118 bài Laravel và 8 bài JavaScript đều đạt trong môi trường kiểm thử. Kết quả này hỗ trợ kiểm tra hồi quy các tình huống đã viết, nhưng chưa thay thế kiểm thử trên trình duyệt, MySQL hoặc dịch vụ bên ngoài.

**9. Dashboard có phải doanh thu thực thu không?**

Chưa nên gọi là doanh thu thực thu. Thống kê hiện dựa trên tổng giá trị các đơn chưa hủy; cần phân biệt với số tiền thực tế đã thu.

## IV. Lưu ý trước buổi báo cáo

- Đối chiếu sơ đồ, hình ảnh và nội dung các mốc đã báo cáo với tài liệu thực tế trước khi trình bày.
- Kiểm tra lại PayPal Sandbox, email, MySQL và các tình huống đồng thời. Phí giao hàng mặc định hiện được cấu hình 15.000 đồng; chưa xác nhận tích hợp đơn vị vận chuyển thực tế.
- Tại thời điểm rà soát chưa thấy gói ZIP bàn giao trong thư mục làm việc; cần kiểm tra lại nơi lưu hoặc tạo lại trước khi nộp.
- Mốc 26/12 chưa đến tại ngày cập nhật; chỉ trình bày các công việc dự kiến là đã hoàn thành sau khi thực sự làm xong.