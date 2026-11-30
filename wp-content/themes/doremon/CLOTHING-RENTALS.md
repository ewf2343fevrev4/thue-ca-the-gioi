# Thuê quần áo — hướng dẫn vận hành

Đã tích hợp vào theme `doremon`, giỏ hàng, checkout AJAX, tài khoản và loại đơn `doremon_rental_order` đang có. Website hiện không dùng WooCommerce; sản phẩm là `doremon_clothing`, không phải WooCommerce Variable Product.

## Cấu hình đã áp dụng

Cả Amiri Jean (ID 29), Amiri Hoodie (ID 31) và All Over Crystal MX1 Jean (ID 42) đều có M=5, L=2, XL=1; cọc 200.000đ mỗi lượt thuê. Đây là tổng số bộ theo size, không phải số còn trống sau khi trừ lịch thuê.

| Sản phẩm | 1 ngày | 3 ngày | 7 ngày | 14 ngày |
| --- | ---: | ---: | ---: | ---: |
| Amiri Jean | 900.000đ | 1.620.000đ | 2.700.000đ | 4.500.000đ |
| Amiri Hoodie | 800.000đ | 1.440.000đ | 2.400.000đ | 4.000.000đ |
| All Over Crystal MX1 Jean | 600.000đ | 1.080.000đ | 1.800.000đ | 3.000.000đ |

Giữ giá/ngày hiện có. Gói mặc định: 3 ngày ×1,8; 7 ngày ×3; 14 ngày ×5. Ngày lẻ nội suy giữa hai gói; trên 14 ngày tính theo giá trung bình của gói 14 ngày. Tổng giá không giảm khi tăng ngày. Các giá trong bảng chưa bao gồm cọc.

Trong Admin, sửa sản phẩm Quần áo → **Size, tồn kho & gói thuê quần áo**:

- Nhập mỗi dòng `M=5`, `L=2`, `XL=1`; hỗ trợ size số như `30=2`. Size có số bộ 0 bị khóa.
- Giá 1 ngày dùng ô Giá thuê hiện có. Để trống giá 3/7/14 ngày để dùng công thức, hoặc nhập tổng tiền của từng gói.
- Sửa tiền cọc và số ngày chuẩn bị đồ sau ngày trả; mặc định 1 ngày.
- Giá gói hiệu lực được giới hạn từ giá gói trước tới giá ngày × số ngày; giao diện và máy chủ dùng cùng giá hiệu lực.

## Luồng khách hàng

Bấm Thuê quần áo → chọn size, gói 1/3/7/14 ngày và ngày nhận → xem ngày trả, tiền thuê, cọc → thêm giỏ → đăng nhập → checkout hiện có. Mỗi dòng là một bộ; nút +/− thay đổi số ngày, tự cập nhật ngày trả và giá. Chọn lại cùng sản phẩm, size và ngày nhận sẽ cập nhật một dòng.

Ngày trả = ngày nhận + số ngày; ngày nhận không được trong quá khứ. Thời gian dùng múi giờ WordPress. Thay đổi ngày/gói kiểm tra lại size còn trống. Kiểm tra cuối cùng luôn thực hiện trên máy chủ khi checkout, không tin giá hoặc số lượng do trình duyệt gửi lên.

Tài khoản → **Quần áo đã thuê** nằm dưới thư viện Game. Chỉ chủ đơn thấy lịch thuê của mình, có bộ lọc trạng thái, chi tiết tiền thuê/cọc và lịch sử gia hạn. Khu vực này tự cập nhật mỗi phút khi không có thao tác đang mở.

## Lịch thuê, tồn kho và gia hạn

- Tồn kho tính theo sản phẩm + size + số bộ bị chiếm đồng thời, bao gồm các dòng trong cùng giỏ khi checkout.
- Với 1 ngày chuẩn bị: nhận ngày 20, trả ngày 23 thì lịch tiếp theo bắt đầu từ ngày 24. Có thể đặt trước cho thời gian tương lai nếu còn sức chứa.
- Khi quá hạn mà chưa được Admin xác nhận trả, bộ đồ tiếp tục chiếm tồn kho cho cả lịch tương lai. Nếu khách trả muộn, cửa hàng cần xử lý các lịch đã nhận trước đó.
- Sau khi xác nhận trả, tính thời gian chuẩn bị từ ngày trả thực tế.
- Trạng thái: Chờ nhận → Đang thuê → Sắp đến hạn (còn tối đa 2 ngày) → Quá hạn nếu qua ngày trả. Chỉ Admin chuyển thành Đã trả.
- Gia hạn dành cho lượt đang thuê/sắp trả/quá hạn thuộc chính tài khoản. Ngày trả mới phải sau hôm nay và không xung đột lịch khác. Gia hạn nối từ ngày trả cũ, tính phí số ngày thêm theo bảng giá hiện hành, không thu cọc lần hai.
- Checkout gia hạn tạo chứng từ thanh toán liên kết với lượt gốc, cập nhật ngày trả và tổng số ngày ở lượt gốc. Lịch sử tài khoản không tạo một lượt thuê độc lập cho chứng từ gia hạn.
- Khóa MariaDB theo sản phẩm/đơn và transaction InnoDB bảo vệ quá trình kiểm tra rồi lưu. Nếu ghi dữ liệu thất bại, hủy toàn bộ thay đổi của checkout.

## Admin: trả đồ và cọc

Mở **Đơn thuê** → chọn đơn → khung **Quần áo — Lịch thuê, trả đồ & hoàn cọc**. Khung hiển thị size, ngày nhận/trả, số ngày, tiền thuê, cọc, trạng thái và các lần gia hạn.

1. Khi đã nhận lại đồ, bấm **Xác nhận đã trả**. Hệ thống lưu thời điểm và người xác nhận.
2. Sau khi đã hoàn tiền cho khách, bấm **Xác nhận hoàn cọc**. Chỉ cho xác nhận sau khi đã trả đồ; thao tác lặp không tạo thêm lần hoàn.

Tiền thuê và cọc lưu riêng ở `_doremon_order_rental_total` và `_doremon_order_deposit_total`; `_doremon_order_total` là tổng phải thanh toán. `rental_price_total` trong lượt gốc là tiền thuê lũy kế sau gia hạn. Tổng chứng từ gốc giữ nguyên để không đếm phí gia hạn hai lần khi cộng các chứng từ. Doanh thu thuê phải cộng `_doremon_order_rental_total`, không cộng cọc.

**Giới hạn thanh toán hiện có:** checkout của website tự ghi “Đã thanh toán” khi xác nhận đơn, chưa kết nối cổng thu tiền thực tế. Nâng cấp này giữ cơ chế đó. Xác nhận hoàn cọc chỉ ghi nhận việc đã hoàn tiền bên ngoài; không tự chuyển tiền. Cần đối soát tiền thực tế theo cách vận hành hiện tại.

Đơn cũ thiếu size/ngày vẫn được giữ trong lịch sử, không tự đoán lịch hoặc trừ tồn kho. Cửa hàng cần rà soát các lượt thuê cũ còn giữ đồ khi quản lý tổng số bộ.

## File triển khai

Các file mới:

| File | Vai trò |
| --- | --- |
| `inc/clothing-rentals.php` | Giá, lịch, tồn kho, quyền truy cập, AJAX, giao dịch và gia hạn |
| `inc/clothing-admin.php` | Cấu hình sản phẩm, xác nhận trả đồ/hoàn cọc |
| `template-parts/clothing-picker.php` | Hộp chọn size, gói và ngày |
| `template-parts/account-clothing.php` | Lịch sử thuê cá nhân |
| `js/clothing-rentals.js` | Bộ chọn, ngày thuê trong giỏ, gia hạn, hiệu ứng sóng nhẹ |
| `css/clothing-rentals.css` | Giao diện responsive riêng cho Quần áo |
| `tests/clothing-rentals.php` | Kiểm thử tích hợp WordPress, rollback dữ liệu mẫu |
| `tests/clothing-cart.cjs` | Kiểm thử hành vi JavaScript bằng DOM mô phỏng |

Các file có mở rộng: `functions.php` (nạp module, nhánh checkout Quần áo, thông tin đơn); `js/script.js` (điểm tích hợp giỏ dùng chung); `footer.php` (modal, tổng cọc, giỏ trên trang Quần áo); `header.php` (liên kết lịch sử); `page-account.php` (nạp phần Quần áo); `page-quan-ao.php` và `single-doremon_clothing.php` (nút thuê). Hai test Game được điều chỉnh dữ liệu Quần áo trong giỏ hỗn hợp để kiểm tra tích hợp mới.

Không thay đổi `inc/game-rentals.php`, `template-parts/account-games.php`, `page-game.php`, `single-doremon_game.php` và `style.css`. Code đã lưu đầy đủ trong các file trên, không cần chèn thêm snippet vào Admin.

## Kiểm tra

Chạy từ thư mục gốc WordPress, với Apache/MySQL XAMPP hoạt động:

```powershell
& 'D:/xampp/php/php.exe' 'wp-content/themes/doremon/tests/clothing-rentals.php'
& 'D:/xampp/php/php.exe' 'wp-content/themes/doremon/tests/game-rentals.php'
node 'wp-content/themes/doremon/tests/clothing-cart.cjs'
node 'wp-content/themes/doremon/tests/game-cart.cjs'
```

Đã kiểm tra cú pháp PHP/JS, checkout thực qua WordPress trong transaction rollback, giá/cọc, lịch trùng, khóa từ hai kết nối DB, rollback khi lỗi ghi dữ liệu, quyền chủ đơn, gia hạn và thao tác Admin. Các trang chủ/Game/Quần áo/Tài khoản trả HTTP 200 và nạp tài nguyên mới. Chưa kiểm tra trực quan bằng trình duyệt vì phiên công cụ không có trình duyệt kết nối; test DOM mô phỏng không thay thế kiểm tra hiển thị thực tế.
