# Thuê Game: cấu hình và vận hành

Tính năng dùng theme `doremon`, sản phẩm `doremon_game` và đơn `doremon_rental_order` hiện có. Website không dùng WooCommerce. Quần áo tiếp tục dùng `quantity` và giá theo ngày; Game dùng `quantity = 1`, còn `rental_days` là thời gian thuê.

## Cấu hình trong Admin

1. Vào **Game → Sửa Game**.
2. Ô **Giá thuê** hiện có là giá gói **1 ngày**.
3. Trong **Gói thuê & link tải Game**, nhập **tổng giá gói** 10, 20, 30 ngày và **link tải HTTP/HTTPS** thật.
4. Bấm **Cập nhật**. Để trống giá gói để dùng mặc định. Game chưa có link tải hoặc giá 1 ngày bằng 0 sẽ chưa nhận đặt thuê.
5. Trong **Cài đặt → Tổng quan**, kiểm tra múi giờ. Hệ thống dùng múi giờ WordPress để hiển thị ngày và cộng ngày thuê. Khi kiểm tra, website đang đặt UTC (`+00:00`); có thể chọn `Ho Chi Minh` nếu vận hành theo giờ Việt Nam.

Không tự tạo link tải giả hoặc thay link ảnh thành file game. Bốn Game hiện tại cần được bổ sung link tải thật trong các ô mới.

## Giá và ngày lẻ

Nguồn cấu hình phía máy chủ: `inc/game-rentals.php`.

- `doremon_game_package_days()`: bốn mốc 1, 10, 20, 30 ngày; giao diện đọc các mốc từ máy chủ.
- `doremon_game_default_rates`: filter cho mức mặc định 100%, 80%, 70%, 60% của giá ngày × số ngày. Giá riêng từng Game nhập trong Admin được ưu tiên.
- `doremon_game_prices()`: chuẩn hóa giá để tổng tiền không giảm khi tăng ngày và không vượt giá ngày × số ngày. Giá nhập ngoài khoảng sẽ được giới hạn khi tính giá; giá lưu trong ô vẫn giữ nguyên để quản trị viên sửa.
- `doremon_game_price_for_days()`: chia đều chênh lệch giữa hai gói, làm tròn đến đồng. Sau mốc cuối, tính theo giá bình quân của gói cuối.
- `doremon_game_max_days`: filter giới hạn ngày, mặc định 3650; tối thiểu 30 để đủ bốn gói.
- `gamePriceForDays()` trong `js/script.js` dùng cùng công thức để cập nhật giỏ tức thì. Nếu sửa công thức, sửa cả hai hàm và chạy lại kiểm tra.

Ví dụ giá ngày 10.000đ: 10 ngày = 80.000đ; 11 ngày = 86.000đ; 20 ngày = 140.000đ; 30 ngày = 180.000đ; 31 ngày = 186.000đ.

Máy chủ luôn tự tính giá từ metadata. Giá khác với giá vừa hiển thị trong giỏ bị từ chối, yêu cầu khách xem lại giá trước khi xác nhận.

## Luồng thuê và tài khoản

- Bấm **Thuê Game** → chọn gói → **Thêm gói vào giỏ**. Chọn lại cùng Game sẽ thay gói trên dòng hiện có.
- `+`/`−` của Game đổi từng ngày. Game luôn có một quyền thuê trên một dòng. Quần áo giữ cách tăng/giảm số lượng.
- Khách chưa đăng nhập có thể chọn gói; khi thanh toán giỏ có Game, website yêu cầu đăng nhập/đăng ký. Đăng nhập qua hộp này chuyển giỏ khách sang tài khoản vừa đăng nhập, rồi mở giỏ để xác nhận lại. Giỏ chỉ có quần áo vẫn đặt được khi chưa đăng nhập.
- Đơn ghi các trường `rental_days`, `rental_start`, `rental_expires` trong `_doremon_order_items`, bên cạnh tên, giá, loại và số lượng hiện có. Mốc thời gian là Unix timestamp; ngày hết hạn được cộng theo múi giờ WordPress.
- Trang **Tài khoản → Game tôi đã thuê** chỉ truy vấn đơn đã thanh toán có `_doremon_customer_user_id` trùng ID đang đăng nhập; không dùng email nhập ở checkout để nhận quyền.
- Lịch sử giữ từng lần thuê; bộ lọc hiển thị tất cả/đang thuê/đã hết hạn. Bộ đếm Game đang thuê tính các Game khác nhau.
- Từ thời điểm `hiện tại >= hết hạn`, endpoint khóa tải ngay. Trang đang mở cập nhật trạng thái mỗi 30 giây và khi quay lại tab.
- **Gia hạn thuê** mở lại hộp gói và checkout. Sau xác nhận, tạo đơn mới, bắt đầu kỳ thuê mới từ thời điểm xác nhận, giữ đơn cũ trong lịch sử. Các kỳ thuê đang còn hạn không bị xóa.
- Giỏ Game cũ có số lượng được chuyển sang số ngày tương ứng và lấy lại giá mới. Đơn Game cũ chưa có thời hạn hiển thị “Chưa có thời hạn (đơn cũ)”; không tự gán hạn hoặc mở quyền tải không có căn cứ.

## Thanh toán và quyền tải

**Checkout hiện có không kết nối cổng thanh toán.** Nó ghi “Đã thanh toán” khi khách bấm xác nhận; tính năng này giữ cơ chế đó để tương thích với website. Các kiểm tra thành công không có nghĩa đã thu tiền qua ngân hàng. Nếu đưa vào kinh doanh cần nối trạng thái đã thanh toán với xác nhận đáng tin cậy của cổng thanh toán trước khi cấp quyền.

Link xuất hiện trên trang và trong phản hồi checkout là `admin-post.php?action=doremon_game_download...`, không phải URL file thật. Endpoint kiểm tra đăng nhập, nonce, đúng chủ đơn, trạng thái thanh toán, loại Game, trạng thái xuất bản và hạn thuê **mỗi lần truy cập**, rồi chuyển đến link do Admin quản lý. Nonce không thay thế kiểm tra quyền sở hữu (theo [tài liệu WordPress](https://developer.wordpress.org/reference/functions/check_ajax_referer/)).

Website chặn việc **lấy lại link qua hệ thống** sau khi hết hạn. Nó không thể thu hồi file đã tải hoặc chặn truy cập một URL bên ngoài mà khách đã biết sau lần chuyển hướng. Nếu cần bảo vệ cả URL đích, dùng kho file riêng có URL ký ngắn hạn hoặc dịch vụ tải kiểm tra quyền; chưa có tích hợp kho file như vậy trong dự án.

## Những file liên quan

- `inc/game-rentals.php`: cấu hình giá, metadata Admin, quote AJAX, quyền tải, truy vấn lịch sử, thời hạn.
- `functions.php`: tích hợp đơn thuê, tổng tiền và thông tin Admin; trả ID đăng nhập để chuyển giỏ khi cần.
- `js/script.js`: chọn gói, giỏ theo ngày, đăng nhập tiếp tục checkout, bộ lọc và cập nhật hạn.
- `footer.php`, `style.css`: hộp chọn gói, nhãn tổng tiền và giao diện.
- `page-game.php`, `single-doremon_game.php`: nút thuê và giỏ ở danh sách Game.
- `page-account.php`, `template-parts/account-games.php`, `header.php`: thư viện và lịch sử cá nhân.

## Kiểm tra

Từ thư mục gốc WordPress:

```powershell
node --check wp-content/themes/doremon/js/script.js
node wp-content/themes/doremon/tests/game-cart.cjs
& D:/xampp/php/php.exe wp-content/themes/doremon/tests/game-rentals.php
```

Kiểm tra PHP cần MySQL đang chạy và các bảng dùng InnoDB. Nó tạo dữ liệu thử trong transaction, chạy handler checkout thật và rollback trong `finally`; không gửi email hoặc tải file. Kiểm tra Node chạy logic chọn gói/giỏ với DOM mô phỏng, không thay thế kiểm tra giao diện trên trình duyệt.

Đã kiểm tra các giá mốc/ngày lẻ; giỏ hỗn hợp; giữ số lượng quần áo; gộp giỏ cũ; chặn giá giả, ngày sai, Game trùng và khách chưa đăng nhập; phạm vi tài khoản; hết hạn; gia hạn; endpoint quyền tải và các trang HTTP chính. Công cụ trình duyệt chưa khả dụng để kiểm tra trực quan desktop/mobile.
