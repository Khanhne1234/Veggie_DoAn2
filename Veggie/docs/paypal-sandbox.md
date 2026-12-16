# Thanh toán và hoàn tiền PayPal Sandbox

Luồng PayPal trong dự án chỉ gọi môi trường Sandbox. Cấu hình `PAYPAL_MODE=sandbox`, `PAYPAL_CLIENT_ID` và `PAYPAL_CLIENT_SECRET` bằng thông tin của ứng dụng Sandbox; giữ bí mật client secret. Chạy `php artisan migrate` sau khi cập nhật mã để tạo các bảng theo dõi giao dịch và hoàn tiền.

Các lệnh Artisan trong tài liệu này phải được chạy từ thư mục ứng dụng `Veggie`. Nếu PowerShell đang ở thư mục gốc dự án `E:\DoAn2`, trước tiên chạy:

```powershell
cd E:\DoAn2\Veggie
```

## Hủy đơn và hoàn tiền

- Khách được hủy đơn đang chờ; quản trị được hủy đơn đang chờ hoặc đang xử lý. Đơn bị hủy và tồn kho được trả một lần. Với khoản PayPal đã thu, hệ thống ghi yêu cầu hoàn toàn bộ và gửi đến PayPal sau khi lưu việc hủy.
- Trạng thái đơn và hoàn tiền là hai trạng thái độc lập. Trang chi tiết đơn quản trị có nút kiểm tra lại; trạng thái chưa xác định không có nghĩa là PayPal đã từ chối hoặc đã hoàn tiền.
- Khi tiến trình bị gián đoạn hoặc PayPal trả kết quả chờ, chạy `php artisan paypal:reconcile-refunds` để kiểm tra các yêu cầu chưa hoàn tất. Các lỗi xác định cần được kiểm tra trong trang quản trị; không tạo yêu cầu mới bằng tay khi chưa đối chiếu PayPal. Nếu yêu cầu quá hạn an toàn để gửi lại, kiểm tra giao dịch trong PayPal Sandbox.

## Đối soát thanh toán

Trước khi capture, hệ thống lưu một payment attempt. Nếu không nhận được kết quả hoặc đã thu tiền nhưng chưa tạo được đơn, chạy `php artisan paypal:reconcile` hoặc `php artisan paypal:reconcile ID` để đối soát. Trạng thái `needs_review` cần kiểm tra tồn kho, giỏ hàng, báo giá và giao dịch PayPal; không yêu cầu khách thanh toán lại trong lúc chưa rõ kết quả. Việc hoàn tiền một capture chưa gắn với đơn chưa được tự động hóa.

Các lệnh đối soát phải được người vận hành chạy khi cần; dự án không tự cấu hình lịch chạy hay webhook PayPal. Kiểm thử hoàn chỉnh cần một người mua và người bán Sandbox, thực hiện giao dịch thử rồi đối chiếu ở PayPal. Các kiểm thử tự động dùng HTTP giả lập, không xác nhận tích hợp với PayPal thật.
