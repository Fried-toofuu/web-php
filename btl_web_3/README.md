# Quản lý khách hàng PHP/MySQL

Ứng dụng này là demo quản lý khách hàng bằng PHP thuần, MySQL, PDO, Bootstrap 5.3 và giao diện tiếng Việt. README này dành cho người đọc đang mở dự án lần đầu trong XAMPP: sau khi đọc, bạn có thể import database, đăng nhập vào dashboard, kiểm tra danh sách khách hàng, thử AJAX search/delete, quan sát phiên đăng nhập, chạy verifier tĩnh bằng Node và biết phần nào cần kiểm chứng thủ công trong trình duyệt.

## Người đọc và mục tiêu sau khi đọc

Tài liệu này dành cho sinh viên hoặc giảng viên đã cài XAMPP và muốn chạy ứng dụng trên máy cá nhân. Sau khi đọc, bạn có thể:

1. chép thư mục dự án vào `htdocs`,
2. import `database/setup.sql` bằng phpMyAdmin,
3. mở `login.php` trong trình duyệt,
4. đăng nhập bằng tài khoản demo,
5. kiểm tra `dashboard.php`, phiên đăng nhập, previous-login, remember-me, logout,
6. đi qua checklist tạo, xem, sửa, xóa, tìm kiếm AJAX và xóa AJAX khách hàng,
7. chạy chuỗi static verifier S01-S04 và verifier tích hợp M002.

## Yêu cầu trước khi chạy

- XAMPP đã được cài đặt.
- Apache và MySQL trong XAMPP Control Panel có thể khởi động được.
- Có thể mở phpMyAdmin tại `http://localhost/phpmyadmin`.
- Trình duyệt web hiện đại có kết nối Internet nếu muốn tải Bootstrap 5.3, Bootswatch, Font Awesome và Chart.js từ CDN.
- Node.js chỉ cần thiết nếu bạn muốn chạy các verifier tĩnh trong thư mục `scripts`.

Ứng dụng dùng PHP thuần, MySQL qua PDO, giao diện tiếng Việt và Bootstrap 5.3 CDN. Không cần npm hoặc trình biên dịch frontend để chạy web app trong XAMPP.

## Cài đặt trong XAMPP

1. Mở thư mục cài XAMPP.
2. Chép toàn bộ thư mục dự án này vào thư mục `htdocs`.
3. Đặt tên thư mục dễ nhớ, ví dụ `quan-ly-khach-hang`.
4. Khởi động **Apache** và **MySQL** trong XAMPP Control Panel.

URL đăng nhập có dạng:

```text
http://localhost/<ten-thu-muc>/login.php
```

Ví dụ nếu thư mục trong `htdocs` là `quan-ly-khach-hang`, URL là:

```text
http://localhost/quan-ly-khach-hang/login.php
```

## Tạo cơ sở dữ liệu bằng phpMyAdmin

1. Mở `http://localhost/phpmyadmin`.
2. Chọn tab **Import**.
3. Chọn file `database/setup.sql` trong thư mục dự án.
4. Bấm **Go** để import.

File SQL sẽ tạo database tên `quan_ly_khach_hang`, tạo bảng `admins`, tạo bảng `admin_remember_tokens`, tạo bảng `customers`, seed 1 admin demo và seed 10 khách hàng ban đầu. Script có `DROP TABLE IF EXISTS` cho các bảng demo nên có thể import lại khi cần reset dữ liệu.

## Cấu hình kết nối database

Mặc định kết nối nằm trong `config/database.php`:

| Thiết lập | Giá trị mặc định |
| --- | --- |
| Host | `127.0.0.1` |
| Database | `quan_ly_khach_hang` |
| User | `root` |
| Password | rỗng |
| Charset | `utf8mb4` |

Các giá trị này phù hợp với XAMPP mặc định trên máy học tập. Nếu MySQL của bạn dùng mật khẩu khác hoặc host khác, sửa các hằng số trong `config/database.php` cho khớp môi trường local của bạn.

Không đưa mật khẩu thật của môi trường production vào tài liệu hoặc file demo này.

## Đăng nhập demo

Sau khi import database và khởi động Apache/MySQL, mở:

```text
http://localhost/<ten-thu-muc>/login.php
```

Tài khoản demo mặc định:

- Tên đăng nhập: `admin`
- Mật khẩu: `admin123`

Mật khẩu này chỉ dành cho demo local. Trong `database/setup.sql`, mật khẩu được lưu dưới dạng bcrypt hash và trang đăng nhập kiểm tra bằng `password_verify()`.

Đăng nhập thành công sẽ chuyển tới `dashboard.php`. Từ dashboard, bấm **Xem danh sách khách hàng** hoặc mở `customers/index.php` để quản lý khách hàng.

## Checklist UAT M002 trong XAMPP

Checklist này là phần kiểm chứng live trong Apache/MySQL/trình duyệt. Executor Node tĩnh không chạy thay các bước này.

### 1. Auth guard và đăng nhập

- Khi chưa đăng nhập, thử mở trực tiếp `customers/index.php`.
- Kỳ vọng: ứng dụng chuyển về trang đăng nhập.
- Nhập sai username hoặc password.
- Kỳ vọng: thấy thông báo `Tên đăng nhập hoặc mật khẩu không đúng.`
- Nhập `admin` / `admin123`.
- Kỳ vọng: vào được `dashboard.php`, không phải trang danh sách cũ.

### 2. Dashboard và tín hiệu phiên đăng nhập

- Ở `dashboard.php`, kiểm tra thẻ **Tổng khách hàng**.
- Kỳ vọng: số tổng lấy từ bảng `customers`, thường là 10 sau lần import mới.
- Kiểm tra biểu đồ khách hàng theo ngày và theo tháng.
- Kỳ vọng: có Chart.js hoặc trạng thái trống an toàn nếu chưa có dữ liệu phù hợp.
- Kiểm tra bảng **Khách hàng mới nhất**.
- Kỳ vọng: hiển thị tối đa 5 bản ghi mới nhất.
- Kiểm tra thẻ **Quản trị viên**, **Đăng nhập gần nhất** và **Thời gian phiên còn lại**.
- Kỳ vọng: dashboard hiển thị trạng thái phiên đăng nhập, last-login và previous-login. Lần đăng nhập đầu có thể hiển thị `Chưa có dữ liệu` cho lần trước; các lần sau phải cập nhật previous-login.

### 3. Remember-me

- Ở `login.php`, tick **Ghi nhớ đăng nhập trong 7 ngày** rồi đăng nhập.
- Kỳ vọng: vào `dashboard.php` bình thường.
- Đóng và mở lại trình duyệt trong cùng môi trường cookie local, rồi mở lại trang quản trị.
- Kỳ vọng: nếu cookie còn hợp lệ, ứng dụng có thể khôi phục phiên và dashboard hiển thị trạng thái `Đăng nhập bằng ghi nhớ`.
- Bấm **Đăng xuất** sau khi thử remember-me.
- Kỳ vọng: cookie/token ghi nhớ bị thu hồi; mở lại trang quản trị phải quay về đăng nhập.

### 4. Xem danh sách khách hàng

- Ở `customers/index.php`, kiểm tra bảng danh sách.
- Kỳ vọng: có 10 khách hàng seed từ `database/setup.sql` sau lần import mới.
- Bảng hiển thị các cột: STT, Họ tên, Email, Số điện thoại, Địa chỉ, Ngày tạo, Thao tác.
- Mỗi dòng có nút `Sửa` và `Xóa`.

### 5. AJAX tìm kiếm khách hàng

- Ở `customers/index.php`, nhập một phần tên, email, số điện thoại hoặc địa chỉ vào ô tìm kiếm.
- Kỳ vọng: AJAX tìm kiếm/search cập nhật bảng mà không tải lại trang.
- Gõ nhanh nhiều từ khóa liên tiếp.
- Kỳ vọng: request cũ bị hủy an toàn; trạng thái tìm kiếm chỉ phản ánh kết quả mới nhất.
- Xóa ô tìm kiếm hoặc bấm nút xóa tìm kiếm.
- Kỳ vọng: bảng trở lại danh sách mặc định.
- Nếu phiên đăng nhập hết hạn trong lúc tìm kiếm, kỳ vọng UI báo phiên hết hạn thay vì render dữ liệu lỗi.

### 6. Thêm khách hàng

- Bấm `Thêm khách hàng`.
- Gửi form khi bỏ trống các trường bắt buộc.
- Kỳ vọng: thấy các lỗi như `Vui lòng nhập họ tên.`, `Vui lòng nhập email.`, `Vui lòng nhập số điện thoại.`, `Vui lòng nhập địa chỉ.`
- Nhập email sai định dạng, ví dụ `sai-email`.
- Kỳ vọng: thấy lỗi `Email không hợp lệ.`
- Nhập đầy đủ dữ liệu hợp lệ và bấm `Lưu khách hàng`.
- Kỳ vọng: quay về danh sách và thấy thông báo `Khách hàng đã được thêm thành công.`

Ví dụ dữ liệu hợp lệ:

| Trường | Giá trị mẫu |
| --- | --- |
| Họ tên | Nguyễn Demo |
| Email | demo.customer@example.com |
| Số điện thoại | 0900000000 |
| Địa chỉ | 100 Đường Demo, TP. Hồ Chí Minh |

### 7. Sửa khách hàng

- Ở danh sách, bấm `Sửa` trên một khách hàng.
- Thay đổi một vài trường, ví dụ họ tên hoặc số điện thoại.
- Thử nhập email sai định dạng.
- Kỳ vọng: thấy `Email không hợp lệ.` và form giữ lại dữ liệu đã nhập.
- Nhập dữ liệu hợp lệ và bấm `Cập nhật khách hàng`.
- Kỳ vọng: quay về danh sách và thấy thông báo `Thông tin khách hàng đã được cập nhật thành công.`

### 8. Xóa khách hàng bằng AJAX và CSRF

- Ở `customers/index.php`, bấm `Xóa` trên một khách hàng.
- Kỳ vọng: thao tác xóa AJAX gửi POST tới API, kèm CSRF token bảo mật, không tải lại trang khi JavaScript hoạt động.
- Kỳ vọng: vùng trạng thái xóa báo kết quả; dòng khách hàng bị xóa khỏi bảng hoặc bảng được refresh qua hook tìm kiếm.
- Nếu CSRF token hết hạn hoặc không hợp lệ, kỳ vọng UI báo lỗi bảo mật và không xóa dữ liệu.
- Nếu phiên đăng nhập hết hạn, kỳ vọng API trả tín hiệu auth-expired an toàn và UI yêu cầu đăng nhập lại.

### 9. Xóa khách hàng, hủy và xác nhận bằng trang fallback

- Tắt JavaScript hoặc mở trực tiếp liên kết `customers/delete.php?id=<id>` nếu cần kiểm tra fallback.
- Kỳ vọng: thấy trang xác nhận xóa, có thông tin tên và email khách hàng.
- Bấm `Hủy`.
- Kỳ vọng: quay lại danh sách, khách hàng chưa bị xóa.
- Mở lại trang xóa của khách hàng đó và bấm `Xóa khách hàng`.
- Kỳ vọng: quay về danh sách và thấy thông báo `Khách hàng đã được xóa thành công.`

### 10. Bản ghi không tồn tại hoặc ID không hợp lệ

- Thử mở `customers/edit.php?id=999999` hoặc `customers/delete.php?id=999999`.
- Thử mở `customers/edit.php` hoặc `customers/delete.php` khi thiếu tham số `id`.
- Kỳ vọng: thấy thông báo `Không tìm thấy khách hàng.` và có nút quay lại danh sách.

### 11. Đăng xuất và dọn phiên

- Bấm `Đăng xuất` trên thanh điều hướng.
- Kỳ vọng: quay về `login.php?logged_out=1` và thấy thông báo đã đăng xuất.
- Thử mở lại `dashboard.php` hoặc `customers/index.php`.
- Kỳ vọng: bị chuyển về trang đăng nhập.
- Nếu đã bật remember-me trước đó, kỳ vọng token/cookie ghi nhớ không còn tự khôi phục đăng nhập sau logout.

### 12. Timeout phiên 30 phút

- Đăng nhập rồi để trang quản trị không hoạt động tới khi quá 30 phút.
- Sau đó reload `dashboard.php` hoặc thao tác AJAX search/delete.
- Kỳ vọng: phiên đăng nhập/session timeout 30 phút chuyển người dùng về `login.php?expired=1`, hoặc API JSON trả tín hiệu hết hạn để UI yêu cầu đăng nhập lại.
- Không rút ngắn timeout trong code production chỉ để demo nếu không ghi rõ đã hoàn nguyên.

## Kiểm tra tĩnh bằng Node

Dự án có các script verifier tĩnh để kiểm tra cấu trúc code và phát hiện regression mà không cần XAMPP đang chạy:

```bash
node scripts/verify-s01.js
node scripts/verify-s02.js
node scripts/verify-s03.js
node scripts/verify-s04.js
node scripts/verify-m002.js
```

Ý nghĩa từng verifier:

- `verify-s01.js`: kiểm tra nền tảng database, seed admin, login và auth cơ bản.
- `verify-s02.js`: kiểm tra danh sách khách hàng và form thêm khách hàng.
- `verify-s03.js`: kiểm tra sửa/xóa khách hàng và hợp đồng CRUD tiếp theo.
- `verify-s04.js`: Verifier tĩnh cuối cho README và regression S01-S03.
- `verify-m002.js`: verifier tổng hợp M002; nó chạy lại S01, S02, S03, S04, kiểm tra marker dashboard/search/delete/session/setup/style và phát hiện README lệch hợp đồng.

Chuỗi kiểm tra cuối cho M002 là:

```bash
node scripts/verify-s01.js && node scripts/verify-s02.js && node scripts/verify-s03.js && node scripts/verify-s04.js && node scripts/verify-s04.js --self-test && node scripts/verify-m002.js && node scripts/verify-m002.js --self-test
```

Các verifier tĩnh chỉ đọc file nguồn và in các check pass/fail. Chúng không chứng minh rằng Apache, MySQL, phpMyAdmin, phiên đăng nhập, hoặc thao tác trình duyệt thật đã chạy thành công. Để chứng minh live UAT, vẫn cần chạy XAMPP/PHP/MySQL và đi qua checklist trong browser/trình duyệt.

## Troubleshooting

### Khi Node verifier hoặc `node scripts/verify-m002.js` failed/lỗi

- Đọc đúng tên check bị fail trước khi sửa.
- Nếu lỗi nêu child verifier, chạy verifier con được nhắc tới, ví dụ `node scripts/verify-s04.js`.
- Nếu lỗi nêu source marker, kiểm tra file nguồn tương ứng vì code có thể đã lệch hợp đồng.
- Nếu lỗi nêu README gap, bổ sung tài liệu còn thiếu thay vì sửa verifier cho qua.
- Nếu lỗi nêu proof-boundary overclaim, bỏ câu đang nói quá phạm vi của static verifier đối với runtime Apache/MySQL/browser.
- Static/tĩnh Node verifier chỉ kiểm tra source contract; lỗi XAMPP, Apache, MySQL, phpMyAdmin hoặc trình duyệt là nhóm troubleshooting live bên dưới.

### Không mở được `login.php`

- Kiểm tra Apache đã chạy trong XAMPP Control Panel.
- Kiểm tra thư mục dự án nằm trong `htdocs`.
- Kiểm tra URL đúng dạng `http://localhost/<ten-thu-muc>/login.php`.
- Nếu trình duyệt báo 404, kiểm tra lại tên thư mục trong URL.

### Không kết nối được database

- Kiểm tra MySQL đã chạy trong XAMPP Control Panel.
- Kiểm tra đã import `database/setup.sql` bằng phpMyAdmin.
- Kiểm tra database `quan_ly_khach_hang` tồn tại trong phpMyAdmin.
- Kiểm tra cấu hình trong `config/database.php`: host `127.0.0.1`, user `root`, password rỗng, charset `utf8mb4` nếu dùng XAMPP mặc định.

### Đăng nhập admin thất bại

- Kiểm tra đã import đúng `database/setup.sql`.
- Dùng đúng username `admin` và password `admin123`.
- Nếu đã sửa database thủ công, import lại SQL để reset admin demo.
- Nếu thấy thông báo phiên hết hạn, đăng nhập lại từ `login.php`.

### Dashboard không có số liệu hoặc biểu đồ

- Kiểm tra bảng `customers` có dữ liệu seed sau import.
- Kiểm tra trình duyệt tải được Chart.js từ CDN nếu muốn thấy biểu đồ.
- Nếu không có Internet, dữ liệu dashboard vẫn nên hiển thị dạng số/bảng, nhưng biểu đồ có thể không vẽ.

### AJAX tìm kiếm hoặc xóa không hoạt động

- Kiểm tra bạn vẫn đang đăng nhập; phiên hết hạn sẽ làm API trả lỗi auth-expired.
- Kiểm tra tab Network của trình duyệt: search dùng request JSON tới API search; delete dùng POST tới API delete kèm `csrf_token`.
- Nếu xóa báo lỗi CSRF, reload `customers/index.php` để lấy token mới rồi thử lại.
- Nếu JavaScript bị tắt, dùng trang fallback `customers/delete.php?id=<id>` để kiểm tra luồng xóa truyền thống.

### Thêm hoặc sửa khách hàng thất bại

- Email khách hàng phải đúng định dạng.
- Email là duy nhất trong bảng `customers`; nếu dùng trùng email đã có, ứng dụng sẽ báo không thể lưu hoặc cập nhật.
- Các trường họ tên, email, số điện thoại và địa chỉ không được bỏ trống.

### Giao diện không giống Bootstrap

- Ứng dụng dùng Bootstrap 5.3, Bootswatch, Font Awesome và Chart.js từ CDN.
- Kiểm tra máy có Internet hoặc cho phép tải từ CDN.
- Nếu không có Internet, chức năng PHP/MySQL vẫn có thể chạy nhưng giao diện sẽ ít đẹp hơn và biểu đồ/icon có thể thiếu.

## Cấu trúc dự án

```text
api/
  customers/
    search.php          API JSON tìm kiếm khách hàng, yêu cầu đăng nhập
    delete.php          API JSON xóa khách hàng bằng POST và CSRF
assets/
  admin.css             CSS cho dashboard, tìm kiếm và trạng thái xóa
config/
  database.php          Cấu hình PDO cho MySQL local
customers/
  index.php             Danh sách khách hàng, AJAX search và AJAX delete
  create.php            Form thêm khách hàng
  edit.php              Form cập nhật khách hàng
  delete.php            Trang xác nhận xóa khách hàng fallback
database/
  setup.sql             Tạo database, bảng, admin demo, remember-token table và 10 khách hàng seed
includes/
  auth.php              Session, remember-me, CSRF, JSON auth guard và auth guard
  header.php            Layout đầu trang, navbar, Bootstrap/Bootswatch CDN
  footer.php            Layout cuối trang
scripts/
  verify-s01.js         Verifier tĩnh cho nền tảng database/login
  verify-s02.js         Verifier tĩnh cho danh sách và thêm khách hàng
  verify-s03.js         Verifier tĩnh cho sửa/xóa khách hàng
  verify-s04.js         Verifier tĩnh cuối cho README và regression S01-S03
  verify-m002.js        Verifier tĩnh tích hợp M002 cho dashboard/AJAX/session/README
login.php               Trang đăng nhập admin và remember-me
dashboard.php           Bảng điều khiển quản trị, số liệu khách hàng và session metadata
logout.php              Đăng xuất admin và dọn session/remember token
```

## Ghi chú an toàn cho demo

- Tài khoản `admin` / `admin123` chỉ dùng cho môi trường học tập local.
- Không dùng tài khoản demo này cho production.
- Không ghi mật khẩu production vào README hoặc commit vào mã nguồn.
- SQL seed chỉ lưu hash bcrypt của mật khẩu demo; không lưu plaintext password trong database executable.
- CSRF token bảo vệ thao tác xóa AJAX; nếu token hết hạn, reload trang để lấy token mới.
- Static verifier giúp phát hiện drift nguồn/tài liệu, nhưng live proof vẫn là checklist XAMPP/browser ở trên.
