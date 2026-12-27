# KỊCH BẢN THUYẾT TRÌNH ĐỒ ÁN CƠ SỞ 2

## HỆ THỐNG QUẢN LÝ BÁN HÀNG BROCCOLI

**Sinh viên thực hiện:** Châu Hoàng Khanh  
**Mã sinh viên:** 236768  
**Lớp:** DH23TIN08  
**Đề tài:** Website bán thực phẩm trực tuyến

---

## 1. Cách sử dụng kịch bản

- Phần **Thao tác** là những việc em thực hiện trên website khi trình diễn.
- Phần **Lời trình bày** là lời nói tham khảo; có thể diễn đạt tự nhiên, không cần đọc nguyên văn.
- Phần **Giải thích khi giảng viên hỏi** giúp em hiểu cách hệ thống xử lý bên trong.
- Các số tiền, tên sản phẩm, mã đơn và mã giảm giá bên dưới là ví dụ. Khi trình diễn, sử dụng dữ liệu đang có trên máy.

### Chuẩn bị trước buổi báo cáo

1. Mở website trên máy đang chạy dự án và kiểm tra kết nối cơ sở dữ liệu.
2. Chuẩn bị một tài khoản khách đã kích hoạt và một tài khoản quản trị có quyền tương ứng. Có thể mở hai trình duyệt hoặc hai hồ sơ trình duyệt để thao tác đồng thời hai phía.
3. Chuẩn bị sản phẩm còn hàng, ít nhất một địa chỉ giao hàng có đủ thông tin địa phương, một mã giảm giá đang có hiệu lực và còn lượt sử dụng.
4. Nếu trình diễn PayPal: cấu hình tài khoản ứng dụng PayPal Sandbox và chuẩn bị tài khoản **người mua Sandbox**. Kiểm tra dịch vụ hoạt động trước buổi báo cáo; không dùng mật khẩu thật hoặc tài khoản thanh toán thật để trình chiếu.
5. Nếu trình diễn email kích hoạt, đặt lại mật khẩu, phản hồi liên hệ hoặc gửi hóa đơn: kiểm tra cấu hình gửi thư. Nếu môi trường đang dùng mailer `log`, thư được ghi vào log chứ không tự gửi đến hộp thư người nhận.
6. Chuẩn bị một đơn COD và một đơn PayPal Sandbox riêng. Nếu cần trình diễn hủy và hoàn tiền, tạo thêm một đơn PayPal Sandbox đang chờ xử lý, đã thanh toán.
7. Kiểm tra trước thông tin kho và phí giao hàng: **hiện tại dự án dùng chính sách minh họa, lấy TP.HCM làm kho mẫu; không phải báo giá từ đơn vị vận chuyển thực tế.**

> **Sơ đồ nói ngắn gọn:** Khách xem sản phẩm → đăng nhập → thêm giỏ hàng → chọn địa chỉ và mã giảm giá → hệ thống báo giá → chọn COD hoặc PayPal → tạo đơn → quản trị xử lý → khách xác nhận nhận hàng → quản trị xác nhận thu COD nếu có → khách đánh giá.

---

## 2. Mở đầu: giới thiệu đề tài

**Lời trình bày:**

> Em xin chào thầy/cô. Em là Châu Hoàng Khanh, sinh viên lớp DH23TIN08. Hôm nay em xin trình bày đồ án “Hệ thống quản lý bán hàng Broccoli”, là website bán thực phẩm trực tuyến.
>
> Đề tài hỗ trợ hai phía chính. Phía khách hàng giúp người dùng tìm sản phẩm, quản lý giỏ hàng, đặt hàng và theo dõi đơn. Phía quản trị giúp cửa hàng quản lý sản phẩm, đơn hàng, người dùng, mã giảm giá và các liên hệ từ khách hàng.
>
> Em sẽ trình bày theo một quy trình thực tế: đầu tiên là trải nghiệm của khách hàng, tiếp theo là cách quản trị xử lý đơn, sau đó giải thích chi tiết thanh toán PayPal Sandbox, hủy đơn và hoàn tiền.

### Công nghệ và cấu trúc

**Lời trình bày:**

> Phần máy chủ sử dụng PHP và Laravel, tổ chức theo mô hình MVC. Model đại diện và thao tác với dữ liệu; View sử dụng Blade để hiển thị; Controller tiếp nhận yêu cầu, kiểm tra dữ liệu và xử lý nghiệp vụ. Phía trình duyệt sử dụng HTML, CSS và JavaScript. Dự án dùng migration để tạo cấu trúc cơ sở dữ liệu và seeder để tạo dữ liệu mẫu.

**Nếu được hỏi về luồng xử lý:**

> Ví dụ khi khách bấm đặt hàng, trình duyệt gửi yêu cầu tới route thanh toán. Controller kiểm tra dữ liệu, gọi model và các lớp xử lý liên quan để đọc, ghi cơ sở dữ liệu, sau đó trả kết quả về giao diện. Giá trị tiền không chỉ được tin theo dữ liệu gửi từ trình duyệt.

---

## 3. Phía khách hàng: truy cập và tài khoản

### 3.1. Mở website và đăng nhập

**Thao tác:** Mở trang chủ, sau đó chọn biểu tượng tài khoản và đăng nhập bằng tài khoản khách đã chuẩn bị.

**Lời trình bày:**

> Trước hết, em truy cập website với vai trò khách hàng. Người chưa đăng nhập vẫn có thể xem trang chủ, danh sách sản phẩm, chi tiết sản phẩm và thêm sản phẩm vào giỏ hàng. Tuy nhiên, để đặt hàng, quản lý địa chỉ, sử dụng danh sách yêu thích và đánh giá, khách cần đăng nhập.
>
> Tại màn hình này, khách nhập email và mật khẩu. Sau khi xác thực tài khoản hợp lệ và đang hoạt động, hệ thống đưa khách quay lại khu vực mua sắm.

### 3.2. Đăng ký và quên mật khẩu

**Thao tác:** Chỉ mở các màn hình đăng ký và quên mật khẩu để giới thiệu; nếu đã chuẩn bị hộp thư thử nghiệm, có thể trình diễn đầy đủ.

**Lời trình bày:**

> Với khách chưa có tài khoản, hệ thống hỗ trợ đăng ký. Sau khi nhập thông tin hợp lệ, tài khoản được tạo ở trạng thái chờ kích hoạt và hệ thống gửi liên kết kích hoạt qua email. Khách có thể yêu cầu gửi lại email kích hoạt hoặc dùng chức năng quên mật khẩu để nhận liên kết đặt lại mật khẩu.
>
> Mật khẩu được lưu dưới dạng băm, không lưu trực tiếp mật khẩu gốc. Việc nhận email thực tế phụ thuộc cấu hình dịch vụ thư của môi trường chạy.

---

## 4. Giới thiệu các trang trên giao diện khách hàng

### 4.1. Trang chủ

**Thao tác:** Quay lại **Trang chủ**; chỉ vào các khu vực danh mục, sản phẩm và thông tin cửa hàng.

**Lời trình bày:**

> Đây là trang chủ của website. Trang giới thiệu cửa hàng, các nhóm sản phẩm và một số sản phẩm để khách tiếp cận nhanh. Từ thanh điều hướng, khách có thể chuyển sang trang giới thiệu, cửa hàng, liên hệ hoặc sử dụng chức năng tìm kiếm và giỏ hàng.

### 4.2. Về chúng tôi và các trang thông tin

**Thao tác:** Chọn **Về chúng tôi**; nếu có thời gian, mở thêm các trang thông tin khác được điều hướng từ website.

**Lời trình bày:**

> Trang Về chúng tôi cung cấp thông tin giới thiệu cửa hàng. Website cũng có các trang thông tin như dịch vụ, đội ngũ và câu hỏi thường gặp. Đây chủ yếu là nội dung giới thiệu, giúp khách tìm hiểu trước khi mua hàng.

### 4.3. Cửa hàng: danh sách, tìm kiếm và lọc

**Thao tác:** Chọn **Cửa hàng/Sản phẩm**. Tìm một sản phẩm, sau đó thử lọc theo danh mục hoặc mức giá và đổi cách sắp xếp.

**Lời trình bày:**

> Tại trang cửa hàng, hệ thống lấy danh sách sản phẩm từ cơ sở dữ liệu. Khách có thể tìm theo từ khóa, lọc theo danh mục hoặc giá và sắp xếp để lựa chọn sản phẩm phù hợp.
>
> Mỗi sản phẩm hiển thị tên, giá và số lượng tồn. Phần “Còn …” cạnh tên giúp khách biết số lượng hiện có trước khi thêm vào giỏ.

### 4.4. Chi tiết sản phẩm và yêu thích

**Thao tác:** Chọn một sản phẩm còn hàng; giới thiệu ảnh, mô tả, giá, tồn kho, đánh giá, sản phẩm liên quan. Thử thêm vào danh sách yêu thích.

**Lời trình bày:**

> Khi mở chi tiết sản phẩm, khách xem được thông tin cụ thể, đánh giá và các sản phẩm liên quan. Khách đã đăng nhập có thể thêm hoặc xóa sản phẩm trong danh sách yêu thích để xem lại sau.
>
> Khi thêm giỏ, số lượng phải là số nguyên dương và không vượt quá tồn kho. Máy chủ kiểm tra lại vì tồn kho có thể thay đổi sau khi khách mở trang.

### 4.5. Liên hệ và trợ lý hỗ trợ

**Thao tác:** Mở trang **Liên hệ**, giới thiệu form; sau đó mở biểu tượng chat và chọn một câu hỏi có sẵn, ví dụ về cách đặt hàng hoặc phí giao hàng.

**Lời trình bày:**

> Nếu cần hỗ trợ, khách có thể gửi thông tin và nội dung qua trang Liên hệ. Nội dung được ghi nhận để phía quản trị xem và phản hồi.
>
> Ngoài ra, website có trợ lý tư vấn trong khung chat. Khách có thể nhập câu hỏi hoặc chọn câu hỏi gợi ý về sản phẩm, đặt hàng, thanh toán, giao hàng và mã giảm giá. Một số câu hỏi được hệ thống trả lời theo nội dung có sẵn; khi cấu hình dịch vụ phù hợp, hệ thống có thể sử dụng Gemini và có câu trả lời dự phòng nếu dịch vụ không khả dụng.
>
> Trợ lý không trực tiếp tra cứu trạng thái đơn cụ thể trong cuộc trò chuyện. Nếu muốn xem trạng thái, khách vào mục đơn hàng trong tài khoản hoặc liên hệ cửa hàng.

---

## 5. Trình diễn giỏ hàng và địa chỉ giao hàng

### 5.1. Thêm và điều chỉnh giỏ hàng

**Thao tác:** Từ trang chi tiết, chọn số lượng và thêm một hoặc hai sản phẩm; mở giỏ hàng, thay đổi số lượng rồi xóa thử một dòng nếu phù hợp.

**Lời trình bày:**

> Em thêm sản phẩm vào giỏ, sau đó xem lại tên hàng, đơn giá, số lượng và thành tiền. Khách có thể thay đổi số lượng hoặc xóa sản phẩm trước khi thanh toán.
>
> Nếu khách chưa đăng nhập, giỏ hàng được lưu theo phiên. Sau khi đăng nhập, hệ thống hợp nhất giỏ của phiên với giỏ của tài khoản. Nếu tổng số lượng sau hợp nhất vượt tồn, hệ thống yêu cầu khách điều chỉnh trước khi đặt hàng; không tự coi số lượng đó là hợp lệ.

### 5.2. Thông tin cá nhân và địa chỉ

**Thao tác:** Vào **Tài khoản** → khu vực địa chỉ; giới thiệu thêm/sửa địa chỉ và chọn địa chỉ mặc định. Trở lại thanh toán.

**Lời trình bày:**

> Trong tài khoản, khách có thể cập nhật thông tin cá nhân, đổi mật khẩu và quản lý địa chỉ giao hàng. Một địa chỉ gồm người nhận, số điện thoại, địa phương và số nhà, tên đường.
>
> Danh sách địa phương được lấy từ dịch vụ dữ liệu địa phương. Khi lưu, máy chủ kiểm tra thông tin địa phương gửi lên. Địa chỉ cũ nếu chưa có đủ mã địa phương cần được cập nhật, xác nhận lại trước khi tính phí giao hàng.
>
> Đối với đơn đã tạo, hệ thống lưu thông tin giao hàng của đơn tại thời điểm đặt. Nhờ đó, khi khách sửa địa chỉ trong tài khoản, thông tin giao hàng của đơn cũ vẫn được giữ lại.

---

## 6. Thanh toán: báo giá, mã giảm giá và phí giao hàng

**Thao tác:** Từ giỏ hàng chọn thanh toán. Chọn địa chỉ đã lưu; nếu cần, thêm địa chỉ mới ngay tại trang. Chọn một mã đang hoạt động hoặc nhập mã rồi nhấn **Áp dụng**.

**Lời trình bày:**

> Sau khi chọn địa chỉ, hệ thống gửi yêu cầu báo giá đến máy chủ. Máy chủ kiểm tra lại sản phẩm, số lượng tồn, địa chỉ và mã giảm giá, sau đó trả về tạm tính, phí giao hàng, số tiền được giảm và tổng tiền.
>
> Khách có thể chọn mã đang có hoặc nhập mã khác trong cùng khu vực thanh toán. Hệ thống chỉ áp dụng khi mã hợp lệ, đang hoạt động, nằm trong thời gian sử dụng và còn lượt. Mức giảm được tính theo số tiền cố định hoặc phần trăm và không vượt quá tiền hàng.
>
> Phí giao hàng hiện được tính theo vùng của tỉnh/thành so với kho mẫu. Khi em đổi địa chỉ, phí và tổng tiền được cập nhật mà không cần tải lại trang. Trong dự án hiện tại, biểu phí minh họa là cùng tỉnh 15.000 đồng, vùng lân cận 25.000 đồng và vùng xa 35.000 đồng. Đây là cấu hình của đề tài, không phải phí báo trực tiếp từ hãng vận chuyển.

### Ví dụ giải thích cách tính

> Ví dụ tiền hàng là **163.000 đồng**, mã giảm **10%** tương đương **16.300 đồng**, phí giao hàng **15.000 đồng**, thì tổng thanh toán là:
>
> **163.000 − 16.300 + 15.000 = 161.700 đồng.**

> Số liệu này chỉ để giải thích công thức. Khi trình diễn, em dùng số tiền thực tế trên màn hình và loại mã đã chuẩn bị.

**Giải thích khi giảng viên hỏi:**

- Trình duyệt không tự quyết định số tiền cuối cùng; máy chủ tính lại và kiểm tra báo giá trước khi tạo đơn hoặc xử lý PayPal.
- Nếu địa chỉ, phí, giá, giỏ hàng hoặc mã thay đổi, báo giá cũ có thể không còn hợp lệ. Khách cần xem lại tổng tiền trước khi tiếp tục.
- Phân vùng và mức phí là giả định trong cấu hình, không có phép đo km và không kết nối API lấy giá vận chuyển thực.

---

## 7. Luồng thanh toán khi nhận hàng — COD

**Thao tác:** Chọn **Thanh toán khi nhận hàng**, kiểm tra lại tổng tiền và nhấn **Đặt hàng**. Mở chi tiết đơn vừa tạo.

**Lời trình bày:**

> Với COD, khách không thanh toán trực tuyến ở thời điểm bấm đặt hàng. Hệ thống kiểm tra lại thông tin đơn, tồn kho và báo giá. Nếu hợp lệ, hệ thống ghi đơn và chi tiết đơn, trừ tồn kho, ghi nhận lượt sử dụng mã nếu có, đồng thời tạo thông tin thanh toán ở trạng thái chờ.
>
> Lúc này đơn ở trạng thái **chờ xử lý**, chưa thể nói cửa hàng đã thu tiền. Khi quản trị xác nhận đơn, đơn chuyển sang trạng thái đang xử lý. Sau khi khách nhận hàng, khách xác nhận đã nhận để đơn hoàn thành. Đối với COD, phía quản trị sau đó xác nhận đã thu tiền; trạng thái thanh toán mới được cập nhật hoàn tất.

> **Lưu ý khi nói:** Trạng thái xử lý đơn hàng và trạng thái thanh toán là hai thông tin khác nhau. Đặt đơn thành công không đồng nghĩa đã thu tiền COD.

---

## 8. Luồng thanh toán PayPal Sandbox — giải thích chi tiết

### 8.1. Khách thao tác như thế nào?

**Thao tác:** Tạo một giỏ/đơn thử riêng. Ở trang thanh toán, chọn **PayPal**; khi nút PayPal Sandbox xuất hiện, nhấn nút và đăng nhập bằng tài khoản người mua Sandbox đã chuẩn bị; kiểm tra số tiền rồi xác nhận trên cửa sổ PayPal.

**Lời trình bày:**

> Ngoài COD, đề tài hỗ trợ PayPal trong môi trường **Sandbox**, tức môi trường mô phỏng dùng tài khoản và dữ liệu thử nghiệm. Sau khi chọn PayPal, khách nhấn nút PayPal, đăng nhập tài khoản người mua Sandbox và xác nhận giao dịch trên giao diện của PayPal.
>
> Website hiển thị tổng tiền bằng đồng Việt Nam. Do luồng Sandbox của đề tài gửi số tiền bằng USD, hệ thống quy đổi theo tỷ giá được cấu hình cho môi trường thử nghiệm, mặc định **23.000 VND/USD**, rồi làm tròn hai chữ số thập phân. Đây là tỷ giá minh họa của ứng dụng, không phải tỷ giá thị trường theo thời gian thực.
>
> Ví dụ tổng tiền 161.700 đồng sẽ tương đương khoảng **7,03 USD** theo tỷ giá minh họa này. Khi trình diễn, số tiền thực tế phụ thuộc giỏ hàng và cấu hình đang chạy.

### 8.2. Máy chủ xử lý ra sao?

**Lời trình bày:**

> Trước tiên, máy chủ tính lại báo giá và tạo một lần thanh toán trong hệ thống, sau đó yêu cầu PayPal Sandbox tạo đơn thanh toán. PayPal trả về mã đơn PayPal để khách xác nhận.
>
> Sau khi khách đồng ý trên PayPal, máy chủ tiếp tục kiểm tra dữ liệu quan trọng như địa chỉ, giỏ hàng, tồn kho, mã giảm giá và số tiền. Hệ thống ghi nhận phần hàng và lượt mã cần giữ, cùng dữ liệu tại thời điểm thanh toán; sau đó máy chủ gửi yêu cầu **capture**, tức yêu cầu PayPal thực hiện thu tiền mô phỏng.
>
> Chỉ khi PayPal xác nhận giao dịch hoàn tất và số tiền, loại tiền khớp với thông tin cần thanh toán, hệ thống mới ghi nhận thanh toán thành công và tạo đơn. Đơn hàng lúc này vẫn cần cửa hàng xử lý và giao; “đã thanh toán” không có nghĩa là “đã giao hàng”.

### 8.3. Nếu mạng lỗi hoặc chưa rõ kết quả

**Lời trình bày:**

> Nếu kết nối bị gián đoạn hoặc phản hồi không đủ để xác định chắc chắn kết quả, hệ thống đánh dấu giao dịch cần kiểm tra hoặc đối soát. Khi đó không nên yêu cầu khách thanh toán lại ngay vì giao dịch trước có thể đã được PayPal xử lý. Quản trị cần kiểm tra trạng thái giao dịch trước khi tiếp tục.
>
> Hệ thống sử dụng mã yêu cầu ổn định và lưu trạng thái lần thanh toán để hỗ trợ xử lý lặp an toàn hơn. Nếu PayPal xác nhận giao dịch không thu tiền và đã bị hủy, hệ thống giải phóng phần hàng và lượt mã đang giữ theo luồng xử lý tương ứng.

> **Không khẳng định:** đã tích hợp tiền thật, đã được PayPal xác nhận khi chưa kiểm tra kết quả, hoặc tỷ giá được cập nhật tự động theo thị trường.

---

## 9. Theo dõi đơn, xác nhận nhận hàng và đánh giá

**Thao tác:** Vào **Tài khoản** → danh sách đơn hàng → mở chi tiết đơn. Sau khi phía quản trị đã chuyển đơn sang đang xử lý, thực hiện xác nhận đã nhận trên đơn thử phù hợp. Mở sản phẩm thuộc đơn hoàn thành để trình diễn đánh giá.

**Lời trình bày:**

> Khách xem được danh sách đơn, trạng thái, thông tin giao hàng, các sản phẩm và tổng tiền. Trên một số màn hình, trạng thái được cập nhật định kỳ mà khách không cần tự tải lại trang.
>
> Khi đơn đang ở trạng thái đang xử lý và khách đã nhận hàng, khách có thể xác nhận đã nhận để đơn chuyển sang hoàn thành. Sau đó, khách có thể đánh giá sản phẩm đã mua trong đơn hoàn thành.
>
> Hệ thống chỉ cho phép một khách đánh giá một sản phẩm một lần, kiểm tra điều kiện mua hàng, số sao và nội dung trước khi lưu. Khách chưa mua hoặc đơn chưa hoàn thành không được đánh giá sản phẩm đó.

---

## 10. Hủy đơn và hoàn tiền PayPal

### 10.1. Khi nào được hủy?

**Thao tác:** Mở một đơn thử chưa hoàn thành. Nếu trình diễn hoàn tiền, dùng đơn PayPal Sandbox đã thanh toán và đang chờ xử lý; kiểm tra đúng đơn trước khi bấm hủy.

**Lời trình bày:**

> Khách chỉ được tự hủy đơn của mình khi đơn đang **chờ xử lý**. Với người quản trị có quyền xử lý đơn, hệ thống cho phép hủy đơn chờ xử lý hoặc đang xử lý. Trường hợp đang xử lý, quản trị cần xác nhận hàng vẫn ở kho hoặc đã được hoàn về trước khi hệ thống cộng lại tồn kho. Đơn đã hoàn thành không hủy theo luồng này.
>
> Khi hủy hợp lệ, hệ thống khóa và cập nhật đơn trong giao dịch cơ sở dữ liệu, chuyển trạng thái đơn sang đã hủy và cộng lại tồn kho một lần. Lượt sử dụng mã giảm giá của một đơn đã tạo không tự động được hoàn lại trong luồng hủy thông thường hiện tại.

### 10.2. Hủy đơn COD

**Lời trình bày:**

> Với đơn COD chưa thu tiền, hủy đơn không phát sinh yêu cầu hoàn tiền PayPal. Hệ thống cập nhật trạng thái đơn và tồn kho theo điều kiện hủy.

### 10.3. Hủy đơn PayPal đã thanh toán: tiền được hoàn thế nào?

**Lời trình bày:**

> Với đơn PayPal đã được ghi nhận thanh toán thành công, khi hủy hợp lệ, hệ thống tạo một yêu cầu hoàn tiền gắn với mã giao dịch capture. Trước hết đơn được cập nhật hủy và tồn kho được xử lý trong cơ sở dữ liệu; sau đó hệ thống gửi yêu cầu hoàn tiền đến PayPal Sandbox.
>
> Trạng thái hoàn tiền được theo dõi riêng: có thể đang chờ, đang xử lý, hoàn tất, thất bại hoặc chưa xác định. Chỉ khi PayPal xác nhận hoàn tất mới nói yêu cầu hoàn tiền đã hoàn thành; không nên nói rằng tiền được hoàn ngay chỉ vì nút hủy đã được bấm.
>
> Nếu mạng lỗi hoặc phản hồi không rõ, quản trị kiểm tra trạng thái và thực hiện đối soát, tránh gửi lặp tùy tiện. Dự án có chức năng kiểm tra/thử xử lý lại và lệnh đối soát; tác vụ định kỳ chỉ chạy khi bộ lập lịch Laravel được khởi chạy, không tự khẳng định chạy chỉ bằng việc mở website.

### Phân biệt ba trạng thái

| Thông tin | Ví dụ | Ý nghĩa |
|---|---|---|
| Trạng thái đơn | Chờ xử lý, đang xử lý, hoàn thành, đã hủy | Tiến độ thực hiện đơn hàng. |
| Trạng thái thanh toán | Chờ, hoàn tất | Thông tin thu tiền của phương thức thanh toán. |
| Trạng thái hoàn tiền | Chờ, đang xử lý, hoàn tất, thất bại, chưa xác định | Tiến độ yêu cầu hoàn tiền PayPal, độc lập với việc đơn đã hủy. |

---

## 11. Phía quản trị: đăng nhập và phân quyền

**Thao tác:** Chuyển sang trình duyệt/hồ sơ quản trị, mở `/admin/login` và đăng nhập bằng tài khoản quản trị đã chuẩn bị.

**Lời trình bày:**

> Sau đây em chuyển sang phía quản trị. Phần này có màn hình đăng nhập và phiên xác thực riêng. Sau khi đăng nhập, hệ thống kiểm tra trạng thái tài khoản và quyền của người dùng trước khi cho phép truy cập từng chức năng.
>
> Với dữ liệu phân quyền mặc định, quản trị viên có quyền quản lý người dùng, danh mục, sản phẩm, đơn hàng, liên hệ và mã giảm giá. Nhân viên mặc định được cấp quyền quản lý sản phẩm, liên hệ và mã giảm giá; không mặc định có đầy đủ các quyền của quản trị viên.

> Các quyền thực tế có thể khác nếu dữ liệu phân quyền của môi trường đã được thay đổi. Không giới thiệu rằng hệ thống đã có giao diện cấu hình tùy ý mọi quyền nếu chưa trình diễn được chức năng đó.

---

## 12. Dashboard quản trị

**Thao tác:** Mở **Trang chủ quản trị/Dashboard**; chỉ vào các thẻ thống kê, danh sách đơn gần đây và biểu đồ.

**Lời trình bày:**

> Dashboard giúp quản trị theo dõi nhanh số khách hàng, số sản phẩm còn tồn, số đơn và tổng giá trị đơn. Bên dưới có các bảng và biểu đồ để quan sát dữ liệu theo ngày, tuần hoặc tháng.
>
> Cần lưu ý: chỉ số được gọi là doanh thu ở phiên bản hiện tại là **tổng giá trị các đơn chưa hủy**. Chỉ số này có thể bao gồm đơn đang chờ hoặc chưa xác nhận thu tiền, vì vậy chưa nên gọi là doanh thu thực thu.
>
> Giờ tạo đơn trên hóa đơn và danh sách hiển thị theo giờ Việt Nam. Tuy nhiên, cách gom số liệu theo ngày của biểu đồ hiện vẫn dùng UTC, nên các đơn gần thời điểm chuyển ngày có thể rơi vào nhóm ngày khác với ngày hiển thị trên hóa đơn.

---

## 13. Quản lý danh mục và sản phẩm

### 13.1. Danh mục

**Thao tác:** Mở **Danh mục**; giới thiệu danh sách và form thêm/sửa. Chỉ dùng dữ liệu thử nếu thao tác tạo hoặc xóa.

**Lời trình bày:**

> Danh mục giúp nhóm các sản phẩm, ví dụ rau củ, trái cây, thịt hoặc cá. Quản trị có thể xem, thêm, sửa và xóa danh mục theo quyền được cấp. Hệ thống không cho xóa danh mục khi vẫn còn sản phẩm thuộc danh mục đó.

### 13.2. Sản phẩm và tồn kho

**Thao tác:** Mở **Sản phẩm**; xem danh sách và form thêm/sửa. Thử xem các trường tên, danh mục, giá, số lượng, mô tả và hình ảnh; nếu sửa dữ liệu thật, ghi lại giá trị cũ để khôi phục.

**Lời trình bày:**

> Quản trị hoặc nhân viên có quyền có thể quản lý thông tin sản phẩm, hình ảnh, giá và tồn kho. Máy chủ kiểm tra dữ liệu đầu vào; ví dụ giá không được âm, tồn kho phải là số nguyên không âm.
>
> Khi khách đặt đơn hợp lệ, tồn kho được cập nhật theo số lượng đặt. Nếu đơn được hủy hợp lệ, hệ thống xử lý cộng lại tồn. Sản phẩm đã được tham chiếu trong chi tiết đơn hoặc liên quan giao dịch PayPal chưa giải quyết được bảo vệ khỏi việc xóa làm mất liên kết lịch sử.

---

## 14. Quản lý mã giảm giá

**Thao tác:** Mở **Mã giảm giá**; giới thiệu form phát hành và danh sách mã. Có thể tạo một mã thử với thời gian bắt đầu trong quá khứ, thời gian kết thúc trong tương lai và còn lượt; sau đó mở checkout phía khách để chọn hoặc nhập mã.

**Lời trình bày:**

> Tại đây, người có quyền có thể phát hành mã giảm theo số tiền cố định hoặc theo phần trăm, đặt giới hạn lượt sử dụng và thời gian bắt đầu, kết thúc. Hệ thống kiểm tra dữ liệu như mã không trùng, giá trị hợp lệ, tỷ lệ phần trăm không vượt 100% và thời gian kết thúc sau thời gian bắt đầu.
>
> Danh sách hiển thị mức giảm, số lượt đã dùng, thời hạn và trạng thái. Người quản lý có thể ngừng mã. Mã hiển thị ở checkout vẫn phải được máy chủ kiểm tra lại lúc áp dụng và đặt hàng.

---

## 15. Quản lý đơn hàng và hóa đơn

**Thao tác:** Mở **Đơn hàng**, tìm đơn thử khách vừa tạo, mở chi tiết. Nếu demo COD, xác nhận đơn, chuyển sang phía khách xác nhận đã nhận, sau đó quay lại phía quản trị xác nhận đã thu COD.

**Lời trình bày:**

> Danh sách đơn giúp quản trị xem khách hàng, tổng tiền, trạng thái đơn và trạng thái thanh toán. Tại chi tiết đơn, quản trị xem sản phẩm, thông tin nhận hàng, tiền hàng, giảm giá nếu có, phí giao hàng và tổng tiền.
>
> Với đơn chờ xử lý, quản trị xác nhận để chuyển sang đang xử lý. Với COD, sau khi khách xác nhận đã nhận và đơn hoàn thành, quản trị mới xác nhận đã thu tiền theo luồng hiện có. Với PayPal Sandbox, trạng thái thanh toán được ghi nhận dựa trên kết quả kiểm tra giao dịch PayPal, không phải chỉ dựa vào việc khách bấm nút.

### Hóa đơn, in và gửi email

**Thao tác:** Trên trang chi tiết, chỉ vào ngày tạo, nút in và nút gửi hóa đơn. Chỉ gửi email thử nếu đã chuẩn bị địa chỉ và cấu hình phù hợp.

**Lời trình bày:**

> Hệ thống cho phép xem và in hóa đơn, đồng thời có chức năng gửi hóa đơn qua email. Ngày tạo hiển thị theo giờ Việt Nam; dữ liệu thời gian vẫn được lưu theo UTC để giữ nhất quán. Việc email có đến hộp thư thật hay không phụ thuộc cấu hình gửi thư của môi trường.

---

## 16. Quản lý người dùng, liên hệ và thông báo

### 16.1. Người dùng

**Thao tác:** Mở **Người dùng**; giới thiệu danh sách, vai trò và trạng thái. Không thay đổi tài khoản đang sử dụng khi chưa chuẩn bị dữ liệu thử.

**Lời trình bày:**

> Quản trị có quyền quản lý người dùng có thể theo dõi tài khoản, điều chỉnh vai trò khách hàng/nhân viên và trạng thái phù hợp. Hệ thống có kiểm tra để bảo vệ tài khoản quản trị khỏi các thao tác không hợp lệ.

### 16.2. Liên hệ và thông báo

**Thao tác:** Gửi một liên hệ thử từ phía khách, sau đó mở **Liên hệ** phía quản trị; xem nội dung và chức năng phản hồi nếu mail đã cấu hình. Chỉ vào khu vực thông báo.

**Lời trình bày:**

> Khi khách gửi liên hệ, nội dung được lưu để người có quyền xem, xử lý và phản hồi. Khu vực thông báo hỗ trợ quản trị theo dõi một số sự kiện của hệ thống.
>
> Một số dữ liệu giữa hai phía được cập nhật bằng cách trình duyệt gửi yêu cầu định kỳ đến máy chủ, còn gọi là **polling**. Vì vậy dữ liệu có thể xuất hiện sau một khoảng ngắn; đây không phải WebSocket và không có nghĩa mọi thành phần đều cập nhật tức thời.

---

## 17. Giải thích cơ sở dữ liệu và luồng dữ liệu

**Lời trình bày:**

> Cơ sở dữ liệu được chia theo nhóm nghiệp vụ: tài khoản, vai trò và quyền; danh mục và sản phẩm; địa chỉ và giỏ hàng; đơn hàng, chi tiết đơn và thanh toán; mã giảm giá; đánh giá, yêu thích, liên hệ, thông báo và hội thoại hỗ trợ.
>
> Một khách hàng có thể có nhiều địa chỉ và nhiều đơn. Một đơn có nhiều dòng chi tiết, mỗi dòng gắn với sản phẩm, số lượng và giá. Đơn cũng có thông tin thanh toán và bản sao địa chỉ giao hàng để phục vụ tra cứu về sau.
>
> Với PayPal, hệ thống lưu thêm thông tin lần thanh toán và yêu cầu hoàn tiền để theo dõi giao dịch, đối soát kết quả chưa rõ và hạn chế xử lý lặp.

**Sơ đồ tóm tắt:**

```text
Khách hàng ── có nhiều ──> Địa chỉ
     │
     ├── có giỏ hàng ──> Các sản phẩm trong giỏ
     │
     └── đặt nhiều ──> Đơn hàng ── có nhiều ──> Chi tiết đơn ──> Sản phẩm ──> Danh mục
                           │
                           ├──> Thanh toán ──> Yêu cầu hoàn tiền PayPal nếu phát sinh
                           └──> Thông tin địa chỉ tại thời điểm đặt
```

---

## 18. Kiểm thử và giới hạn cần trình bày trung thực

**Lời trình bày:**

> Em kiểm thử bằng cách thao tác trực tiếp các luồng khách hàng và quản trị trên môi trường local, đồng thời sử dụng kiểm thử tự động cho các nghiệp vụ quan trọng như giỏ hàng, địa chỉ, mã giảm giá, báo giá, đặt hàng, PayPal và hủy đơn.
>
> Trong lần kiểm thử hồi quy gần nhất sau chức năng phí giao hàng, bộ kiểm thử Laravel có 134 bài đạt và bộ JavaScript có 30 bài đạt. Sau thay đổi múi giờ hóa đơn, em tiếp tục chạy 39 bài kiểm thử liên quan và đều đạt. Đây là kết quả của các lần chạy tương ứng, không phải cam kết mọi môi trường đều hoạt động giống nhau.
>
> Một số bài PayPal sử dụng phản hồi giả lập; vì vậy kết quả đó không tự chứng minh đã giao dịch thành công với dịch vụ Sandbox bên ngoài. Cần trình diễn hoặc kiểm tra Sandbox riêng với cấu hình hợp lệ.

**Các giới hạn chính:**

1. PayPal chỉ dùng **Sandbox**, không phải thanh toán tiền thật; tỷ giá là cấu hình minh họa.
2. Phí giao hàng theo vùng và kho TP.HCM hiện là **giả định demo**, không phải tính cước từ hãng giao hàng và không phải tính khoảng cách bằng bản đồ.
3. Địa phương và một số chức năng bên ngoài phụ thuộc dịch vụ mạng; email phụ thuộc cấu hình gửi thư.
4. Polling giúp một số phần tự cập nhật nhưng không phải toàn bộ website cập nhật tức thời.
5. Chỉ số doanh thu dashboard chưa phải doanh thu thực thu; biểu đồ nhóm theo UTC.
6. Trợ lý chat không tự truy xuất trạng thái đơn cụ thể; phần Gemini cần cấu hình và có xử lý dự phòng.
7. Chức năng đánh giá hiện phục vụ khách đã đủ điều kiện; không khẳng định có màn hình quản trị duyệt/xóa đánh giá chuyên biệt.

---

## 19. Câu hỏi vấn đáp thường gặp

### 19.1. Vì sao khách xem được sản phẩm nhưng muốn đặt hàng phải đăng nhập?

> Đề tài cho phép khách vãng lai tham khảo sản phẩm và dùng giỏ theo phiên để thuận tiện. Khi đặt hàng cần tài khoản để liên kết đơn, địa chỉ và lịch sử, đồng thời kiểm tra quyền sở hữu khi khách xem hoặc hủy đơn.

### 19.2. Vì sao cần kiểm tra tồn kho và tổng tiền ở máy chủ?

> Giá, tồn kho, mã và địa chỉ có thể thay đổi sau khi trang được mở; dữ liệu trình duyệt cũng không nên là nguồn quyết định cuối cùng. Máy chủ đọc lại dữ liệu và tính báo giá trước khi đặt hoặc thanh toán.

### 19.3. Hệ thống làm gì nếu hai khách cùng mua gần hết hàng?

> Phần đặt hàng sử dụng giao dịch và kiểm tra tồn ở máy chủ, có khóa dữ liệu trong các bước cần thiết để hạn chế hai thao tác cùng trừ sai tồn. Cần kiểm thử đồng thời trên hệ quản trị cơ sở dữ liệu và môi trường triển khai cụ thể, không chỉ dựa vào một lần demo.

### 19.4. Vì sao cần bản sao địa chỉ trong đơn?

> Địa chỉ trong tài khoản có thể được sửa về sau. Lưu lại thông tin giao hàng tại thời điểm đặt giúp đơn cũ vẫn thể hiện đúng thông tin đã dùng khi mua.

### 19.5. Mã giảm giá được kiểm tra ở đâu?

> Máy chủ kiểm tra mã có tồn tại, đang hoạt động, trong thời gian hiệu lực và còn lượt, sau đó tính theo kiểu giảm và giới hạn mức giảm không vượt tiền hàng. Khi tạo đơn, các điều kiện quan trọng được kiểm tra lại.

### 19.6. Vì sao phí giao hàng thay đổi khi đổi địa chỉ?

> Máy chủ tra tỉnh/thành của địa chỉ theo phiên bản danh mục địa phương và phân vào vùng được cấu hình, rồi tính lại tổng tiền. Đây là cách tính theo bảng vùng minh họa, không đo trực tiếp khoảng cách và không lấy giá hãng vận chuyển.

### 19.7. PayPal Sandbox khác PayPal thật như thế nào trong đề tài?

> Sandbox là môi trường mô phỏng, dùng tài khoản và giao dịch thử, không đại diện cho giao dịch tiền thật. Mã nguồn hiện giới hạn luồng này ở Sandbox; muốn triển khai thực tế phải có cấu hình, chính sách và kiểm thử phù hợp, không thể chỉ kết luận từ bản demo.

### 19.8. Tại sao khách xác nhận trên PayPal rồi mà máy chủ vẫn phải capture và kiểm tra?

> Khách đồng ý trên giao diện PayPal là một bước, nhưng máy chủ vẫn phải yêu cầu và kiểm tra kết quả thu tiền, mã giao dịch, số tiền và loại tiền. Không nên chỉ tin thông báo hoặc dữ liệu từ trình duyệt để ghi thanh toán thành công.

### 19.9. Tại sao đơn đã hủy nhưng hoàn tiền vẫn đang chờ?

> Hủy đơn trong hệ thống và hoàn tiền qua PayPal là hai bước khác nhau. PayPal có thể trả trạng thái đang xử lý hoặc kết nối có thể gián đoạn. Do đó cần theo dõi trạng thái hoàn tiền độc lập; chỉ nói hoàn thành khi có xác nhận phù hợp.

### 19.10. Làm sao hạn chế thu hoặc hoàn tiền lặp?

> Hệ thống lưu lần thanh toán/yêu cầu hoàn, trạng thái và mã yêu cầu để hỗ trợ xử lý lặp an toàn; đồng thời kiểm tra trước khi tiếp tục. Khi kết quả không rõ hoặc đã vượt phạm vi xử lý an toàn, cần đối soát thay vì tự khẳng định giao dịch thất bại và gửi mới tùy tiện.

### 19.11. Đơn hoàn thành đã chắc chắn thu tiền COD chưa?

> Chưa. Đơn hoàn thành thể hiện tiến độ giao hàng, còn thanh toán COD có trạng thái riêng. Quản trị cần xác nhận đã thu tiền theo điều kiện của hệ thống.

### 19.12. Tại sao dữ liệu cũ trên hóa đơn không đổi giờ lưu?

> Hệ thống giữ timestamp theo UTC và chuyển sang múi giờ Việt Nam khi hiển thị. Không cộng thêm bảy giờ trực tiếp vào dữ liệu cũ, vì làm vậy dễ gây sai hoặc cộng lặp.

### 19.13. Chỉ số doanh thu trên dashboard là gì?

> Hiện tại là tổng giá trị những đơn chưa hủy, không chỉ các khoản đã thu. Biểu đồ hiện gom thời gian theo UTC. Nếu cần báo cáo doanh thu thực thu chính xác thì phải xây dựng tiêu chí theo trạng thái thanh toán, hoàn tiền và múi giờ báo cáo.

### 19.14. Chatbot có biết chính xác đơn hàng của khách đang ở đâu không?

> Không. Trợ lý hiện không truy xuất trạng thái vận chuyển của từng đơn trong hội thoại. Nó hướng dẫn khách xem mục đơn hàng trong tài khoản hoặc liên hệ cửa hàng.

### 19.15. Kiểm thử tự động đạt có đồng nghĩa mọi thứ chạy đúng trong thực tế không?

> Không. Kiểm thử tự động xác minh các tình huống đã được viết trong môi trường kiểm thử. Vẫn cần kiểm tra trên trình duyệt, cơ sở dữ liệu triển khai, kết nối email và PayPal Sandbox thực tế nếu sử dụng.

---

## 20. Kết thúc bài thuyết trình

**Lời trình bày:**

> Như vậy, em đã trình bày luồng mua hàng từ phía khách, các chức năng quản lý phía cửa hàng và cách hệ thống xử lý thanh toán, hủy đơn, hoàn tiền. Đề tài đã đáp ứng quy trình bán hàng cơ bản và có kiểm tra lại dữ liệu ở máy chủ.
>
> Trong thời gian tiếp theo, nếu phát triển thực tế, em sẽ hoàn thiện biểu phí và phạm vi giao hàng theo chính sách cửa hàng, tích hợp dịch vụ vận chuyển phù hợp, tiếp tục kiểm thử với dịch vụ bên ngoài và xây dựng báo cáo doanh thu theo khoản thực thu.
>
> Phần trình bày của em đến đây kết thúc. Em xin cảm ơn thầy/cô và sẵn sàng trả lời câu hỏi.

---

## Phụ lục: Vị trí mã nguồn để tự ôn tập

- [Các route phía khách](./Veggie/routes/web.php) và [các route quản trị](./Veggie/routes/admin.php).
- [Đặt hàng, báo giá và PayPal](./Veggie/app/Http/Controllers/Clients/CheckoutController.php).
- [Hủy đơn và hoàn tồn](./Veggie/app/Services/OrderCancellation.php); [xử lý hoàn tiền PayPal](./Veggie/app/Services/PaypalRefundService.php).
- [Quản trị đơn hàng](./Veggie/app/Http/Controllers/Admin/OrderController.php); [đơn hàng phía khách](./Veggie/app/Http/Controllers/Clients/OrderController.php).
- [Biểu phí giao hàng minh họa](./Veggie/config/shipping.php); [cấu hình dịch vụ](./Veggie/config/services.php).
- [Trợ lý tư vấn](./Veggie/app/Http/Controllers/Clients/ChatController.php); [đánh giá sản phẩm](./Veggie/app/Http/Controllers/Clients/ReviewController.php).
- [Dashboard quản trị](./Veggie/app/Http/Controllers/Admin/DashboardController.php); [hóa đơn quản trị](./Veggie/resources/views/admin/pages/order_detail.blade.php); [mẫu email hóa đơn](./Veggie/resources/views/admin/email/invoice.blade.php).
- [Kiểm thử PayPal](./Veggie/tests/Feature/PaypalPaymentAttemptTest.php); [kiểm thử báo giá](./Veggie/tests/Feature/CheckoutQuoteTest.php); [kiểm thử hóa đơn](./Veggie/tests/Feature/InvoiceDetailsTest.php).
