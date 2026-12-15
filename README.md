# Apple Meo Meo - Website Bán Giày Sneaker Theo Mô Hình MVC

Hệ thống website bán giày trực tuyến được xây dựng hoàn chỉnh theo kiến trúc chuẩn **PHP MVC (Model - View - Controller)** thuần, hướng đối tượng (OOP), sử dụng PDO và cơ sở dữ liệu MySQL.

---

## 1. Sơ Đồ Kiến Trúc MVC Bán Giày

```
                                      ┌───────────────┐
                                      │   Trình duyệt │
                                      │  (Khách hàng) │
                                      └───────┬───────┘
                                              │ HTTP Request (?act=... / POST)
                                              ▼
                                      ┌───────────────┐
                                      │   index.php   │ Front Controller
                                      │  (Router.php) │
                                      └───────┬───────┘
                                              │ Điều phối (Dispatch)
                                              ▼
                                    ┌───────────────────┐
                      ┌─────────────┤    Controllers    ├─────────────┐
                      │             └─────────┬─────────┘             │
                      ▼                       │                       ▼
              ┌───────────────┐               │               ┌───────────────┐
              │    Models     │               │               │     Views     │
              │  (PDO / SQL)  │               │               │ (HTML/UI/CSS) │
              └───────┬───────┘               │               └───────▲───────┘
                      │                       │                       │
                      ▼                       │                       │
              ┌───────────────┐               │ Trả dữ liệu Data      │ Render
              │ MySQL Database│───────────────┘───────────────────────┘
              │ (`bangiay2`) │
              └───────────────┘
```

### Nguyên Tắc Hoạt Động 3 Tầng (MVC):
1. **Controller (Bộ điều khiển)**: Tiếp nhận Request từ người dùng thông qua Router, kiểm tra tính hợp lệ dữ liệu, gọi Model tương ứng để lấy hoặc ghi dữ liệu, sau đó truyền data sang View và hiển thị ra màn hình.
2. **Model (Mô hình dữ liệu)**: Chịu trách nhiệm toàn bộ về truy vấn cơ sở dữ liệu MySQL bằng PDO (`Prepared Statements`), bảo vệ chống SQL Injection, xử lý transaction khi tạo đơn hàng & trừ kho biến thể size giày.
3. **View (Giao diện hiển thị)**: Chỉ chứa mã HTML, CSS (Bootstrap 5, FontAwesome) và các thẻ PHP hiển thị (`echo`, `foreach`, `if`), tuyệt đối **không** viết câu lệnh SQL trong View.

---

## 2. Cấu Trúc Thư Mục Dự Án

```
ban giay2/
├── app/
│   ├── Controllers/             # Tầng Điều khiển
│   │   ├── BaseController.php   # Controller cha (render view, flash, auth check)
│   │   ├── HomeController.php   # Trang chủ, banner, giày hot
│   │   ├── ProductController.php# Danh sách giày, lọc danh mục/hãng/giá, chi tiết giày
│   │   ├── CartController.php   # Quản lý giỏ hàng (thêm size, sửa số lượng, xóa)
│   │   ├── CheckoutController.php # Đặt hàng, tính ship, tạo đơn & chi tiết đơn
│   │   ├── AuthController.php   # Đăng nhập, đăng ký tài khoản, đăng xuất
│   │   └── Admin/               # Quản trị viên
│   │       ├── DashboardController.php # Thống kê doanh thu, đơn hàng, biểu đồ
│   │       ├── ProductController.php   # Quản lý giày (Thêm, Sửa, Xóa)
│   │       ├── CategoryController.php  # Quản lý danh mục
│   │       └── OrderController.php     # Quản lý & duyệt trạng thái đơn hàng
│   ├── Core/                    # Khung sườn hệ thống
│   │   ├── Database.php         # Kết nối PDO Singleton
│   │   ├── BaseModel.php        # Lớp Model cha với CRUD & Transaction
│   │   ├── Router.php           # Điều hướng route tập trung
│   │   └── Helper.php           # Các hàm tiện ích: format_price(), url(), flash()
│   ├── Models/                  # Tầng Mô hình dữ liệu
│   │   ├── Product.php          # Sản phẩm giày, tìm kiếm, lọc, liên quan
│   │   ├── ProductVariant.php   # Biến thể: Size (38-44), màu sắc, tồn kho
│   │   ├── Category.php         # Danh mục giày (Sneaker, Running, Basketball...)
│   │   ├── Brand.php            # Thương hiệu (Nike, Adidas, Puma, Converse, Vans)
│   │   ├── Cart.php             # Xử lý giỏ hàng lưu trong Session
│   │   ├── Order.php            # Đơn hàng, thống kê doanh thu
│   │   └── User.php             # Người dùng, phân quyền Admin / Customer
│   └── Views/                   # Tầng Giao diện người dùng
│       ├── layouts/             # Layout dùng chung (header, footer, admin sidebar)
│       ├── client/              # Giao diện khách mua hàng (home, shop, detail, cart...)
│       └── admin/               # Giao diện quản trị (dashboard, products, orders...)
├── config/
│   ├── app.php                  # Cấu hình website
│   └── database.php             # Cấu hình kết nối MySQL
├── index.php                    # Front Controller - Điểm đón request duy nhất
├── .htaccess                    # Rewrite URL thân thiện trên Apache
└── README.md
```

---

## 3. Đặc Thù Mô Hình MVC Cho Website Bán Giày

Khác với các mặt hàng thông thường (như sách hay điện thoại), một website bán giày có nghiệp vụ cốt lõi:
- **Biến thể sản phẩm (Product Variants)**: Một đôi giày cùng tên có nhiều **Size** (38, 39, 40, 41, 42, 43, 44), **Màu sắc** và **Tồn kho riêng từng size**.
- **Quản lý tồn kho theo Size**: Khi khách đặt Size 41, hệ thống phải trừ tồn kho của đúng Size 41 đó mà không ảnh hưởng tới Size 40 hay 42.
- **Transaction an toàn**: Khi đặt hàng, toàn bộ quá trình: Tạo đơn hàng -> Thêm chi tiết đơn -> Trừ kho biến thể đều được đóng gói trong một `PDO Transaction` (`beginTransaction`, `commit`, `rollBack`).

---

## 4. Hướng Dẫn Cài Đặt & Chạy Website

### Cách 1: Chạy nhanh trên Windows
Nhấp đúp vào file `chay_web.bat` trong thư mục dự án. Trình duyệt sẽ tự mở website tại `http://127.0.0.1:8000/`. Giữ cửa sổ màu đen đang mở khi sử dụng website; đóng cửa sổ đó sẽ dừng website.

### Cách 2: Chạy trực tiếp qua Laragon (Khuyên dùng)
1. Bật **Laragon** (Start All: Apache & MySQL).
2. Đảm bảo database `bangiay2` đã có các bảng nền của ứng dụng (`users`, `products`, `product_variants`, `categories`, `brands` và các bảng đơn hàng).
3. Import file `database/feature_migration.sql` vào database `bangiay2` một lần để tạo bảng phiếu nhập kho, đánh giá và video xoay sản phẩm. File migration không xóa hoặc sửa dữ liệu hiện có.
4. Import file `database/order_cancellation_migration.sql` để thêm cột lưu lý do khách hủy đơn; có thể chạy lại an toàn.
5. Import file `database/delivery_completion_migration.sql` để thêm trạng thái giao hàng thành công và thời điểm giao; có thể chạy lại an toàn.
6. Import file `database/wishlist_migration.sql` để tạo bảng sản phẩm yêu thích nếu database chưa có bảng này; có thể chạy lại an toàn.
7. Import file `database/product_gallery_demo_migration.sql` để làm mới gallery của 8 sản phẩm mẫu bằng các ảnh đã xác minh đúng mẫu và màu; có thể chạy lại an toàn. Sản phẩm chưa có ảnh phù hợp sẽ hiện ảnh chờ cập nhật, không dùng ảnh sneaker ngẫu nhiên.
8. Import file `database/demo_admin_login_email_migration.sql` để đồng bộ email tài khoản Admin mẫu cũ với email hiển thị ở trang đăng nhập; có thể chạy lại an toàn.
9. Import file `database/product_3d_model_migration.sql` để thêm cột lưu mô hình 3D cho sản phẩm (tính năng xem giày 3D xoay 360°); có thể chạy lại an toàn.
   Sau đó import `database/product_catalog_fix_migration.sql` để sửa ảnh và thông tin sản phẩm cho đúng mẫu, đúng màu (thay ảnh sai mẫu của AF1, Jordan 1 Chicago, Samba, Puma Suede, Chuck 70; đổi sản phẩm thử "giày gucci X luisvuton" thành Nike Free RN Flyknit Team Red). **Luôn chạy file này sau file ở bước 7**, vì file bước 7 sẽ đưa lại bộ ảnh cũ.
10. Kiểm tra thông tin kết nối trong `config/database.php` (mặc định Laragon: host `127.0.0.1`, port `3306`, user `root`, mật khẩu để trống).
11. Mở trình duyệt và truy cập:
   - Trang người dùng: `http://localhost/webbangiay/bangiay/`
   - Hoặc dùng URL trực tiếp: `http://localhost/webbangiay/bangiay/index.php`

### Cách 3: Chạy bằng PHP Built-in Server
Mở **Laragon Terminal** tại thư mục dự án `C:\laragon\www\webbangiay\bangiay` rồi chạy:
```powershell
php -S localhost:8000
```
Truy cập: `http://localhost:8000/`. Nếu chạy trong PowerShell thông thường và lệnh `php` không được nhận diện, hãy chạy bằng `php.exe` trong thư mục PHP đang chọn của Laragon, ví dụ:
```powershell
C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe -S localhost:8000
```

### Cài thư viện gửi email (PHPMailer)
Thư viện PHPMailer đã nằm sẵn trong thư mục `vendor/`. Nếu thư mục này bị thiếu, mở **Laragon Terminal** tại thư mục dự án và chạy:
```powershell
composer install
```

### Cấu hình gửi email hóa đơn
Sau khi khách đặt hàng, website tự gửi **email hóa đơn** (danh sách sản phẩm, size/màu, đơn giá, giảm giá, phí ship, tổng tiền) cho khách và báo đơn mới cho quản trị viên.

- **Chưa cấu hình (mặc định):** email không được gửi đi mà được lưu thành file `.html` trong `storage/mails/`. Mở file bằng trình duyệt để xem hóa đơn.
- **Gửi email thật qua Gmail:** tạo file `config/mail.local.php` (file này không được đẩy lên GitHub) với nội dung:
  ```php
  <?php
  return [
      'username'   => 'tencuaban@gmail.com',
      'password'   => 'mat-khau-ung-dung-16-ky-tu',
      'from_email' => 'tencuaban@gmail.com',
  ];
  ```
  `password` là **Mật khẩu ứng dụng** của Google (Tài khoản Google → Bảo mật → Xác minh 2 bước → Mật khẩu ứng dụng), không phải mật khẩu Gmail thường. Các tùy chọn khác (host, port...) xem trong `config/mail.php`.

### Tự động hoàn thành đơn đã giao
Khi admin chuyển đơn sang **Giao hàng thành công**, website tự đánh dấu đơn COD đã thanh toán. Khách có thể xác nhận đã nhận hàng để hoàn tất ngay; nếu chưa xác nhận, website tự hoàn tất đơn sau 3 ngày. Website kiểm tra các đơn quá hạn ở mỗi request. Để việc này vẫn chạy khi không có khách truy cập, hãy tạo tác vụ trong Windows Task Scheduler chạy mỗi giờ:

- Program: đường dẫn đến `php.exe` trong Laragon.
- Arguments: `C:\laragon\www\webbangiay\bangiay\scripts\complete_delivered_orders.php`
- Start in: `C:\laragon\www\webbangiay\bangiay`

---

## 5. Các Chức Năng Quản Trị

- Danh mục hỗ trợ cây nhiều cấp; thương hiệu và danh mục được dùng trực tiếp trong bộ lọc cửa hàng và biểu mẫu sản phẩm.
- Thanh tìm kiếm gợi ý cả thương hiệu và giày theo tên hoặc SKU; chọn thương hiệu để lọc danh sách, chọn giày để mở chi tiết, hoặc xem toàn bộ kết quả và tiếp tục lọc theo size/giá.
- Sản phẩm có thể tải tối đa 8 ảnh JPG/PNG/WebP (5 MB/ảnh) và một video MP4 (50 MB) để phát tự động lặp lại ở trang chi tiết; quản lý mô tả và nhiều biến thể size/màu với giá riêng.
- Video xoay do quản trị viên tải lên riêng cho từng sản phẩm; khi chưa có video, trang chi tiết chỉ hiển thị ảnh tĩnh, không giả lập xoay từ một ảnh.
- Tồn kho chỉ tăng qua phiếu nhập theo từng SKU. Biến thể có tồn không quá 5 đôi được cảnh báo sắp hết; xóa sản phẩm sẽ chuyển sang ẩn để giữ lịch sử kho/đơn.
- Khách hàng xem lịch sử đơn trong mục **Đơn hàng của tôi** và có thể hủy đơn đang chờ xử lý hoặc đã xác nhận bằng cách nhập lý do. Khi hủy thành công, tồn kho được hoàn lại; đơn đang giao hoặc đã hoàn tất không thể hủy.
- Khách hàng đăng nhập để gửi một đánh giá cho mỗi sản phẩm. Đánh giá chờ duyệt; quản trị viên có thể hiển thị, ẩn và phản hồi. Đánh giá được duyệt xuất hiện ở trang chi tiết sản phẩm.
- **Tài khoản & phân quyền** (menu *Tài Khoản & Phân Quyền*): xem danh sách người dùng kèm số đơn và tổng chi tiêu, tìm theo tên/email/SĐT, lọc theo vai trò và trạng thái, đổi vai trò (Khách hàng, Nhân viên kho, Quản trị viên, Quản trị tối cao) và khóa/mở khóa tài khoản. Tài khoản bị khóa bị đăng xuất ngay ở lần tải trang tiếp theo. Không ai tự khóa hoặc tự đổi quyền của mình; chỉ **Super Admin** được cấp/thu hồi quyền quản trị.
- **Tài khoản của tôi** (khách hàng, menu tên người dùng → *Tài Khoản Của Tôi*): sửa họ tên, số điện thoại, đổi mật khẩu (phải nhập mật khẩu hiện tại), xem địa chỉ đã lưu và thống kê đơn hàng.
- **Xem giày 3D xoay 360°**: trong form thêm/sửa sản phẩm, admin tải lên một file mô hình 3D `.glb` (glTF 2.0, tối đa 30 MB; file sai định dạng bị từ chối). Ở trang chi tiết, khách bấm vào ảnh giày hoặc nút **Xem 3D 360°** để mở trình xem 3D: kéo để xoay mọi hướng (kể cả xem đế), cuộn/chụm 2 ngón để phóng to, nút tự xoay, đặt lại góc nhìn, toàn màn hình, và xem AR trên điện thoại hỗ trợ. Sản phẩm có mô hình 3D được gắn nhãn **3D** ở trang chủ và danh sách. Trình xem dùng thư viện [`<model-viewer>`](https://modelviewer.dev/) của Google, chỉ tải khi khách mở hộp xem 3D. Có thể tìm mô hình giày `.glb` miễn phí trên Sketchfab (lọc "Downloadable", định dạng glTF) hoặc tự quét 3D bằng ứng dụng điện thoại (Polycam, Luma AI).
- **Gợi ý sản phẩm thông minh** ở trang chi tiết: chấm điểm theo sản phẩm thường được mua cùng, danh mục trùng, cùng thương hiệu, cùng tầm giá (±30%) và độ bán chạy; chỉ gợi ý sản phẩm đang bán và còn hàng, kèm lý do gợi ý trên từng thẻ.

---

## 6. Tài Khoản Kiểm Thử

| Vai trò | Email | Mật khẩu | Chức năng |
|---|---|---|---|
| **Quản trị viên (Admin)** | `admin@applemeomeo.vn` | `123456` | Toàn quyền quản trị Dashboard, Giày, Đơn hàng, Danh mục |
| **Khách hàng (Customer)** | `phong@gmail.com` | `123456` | Mua hàng, chọn size, xem giỏ, thanh toán đơn |

---

## 7. Nguồn Tài Nguyên Bên Thứ Ba

- Mô hình 3D sản phẩm (thư mục `uploads/products/models/`), tải từ Sketchfab theo giấy phép [Creative Commons Attribution 4.0](https://creativecommons.org/licenses/by/4.0/):
  - `nike-air-force-1-triple-white.glb` — "[NIKE AIR FORCE 1 LOW WHITE gs](https://sketchfab.com/3d-models/f1dd6acdd64a4333aba89d176b6e3d75)" của SRUSH651 (@THE-OFFICIAL-SRUSH651).
  - `air-jordan-1-high-og-chicago.glb` — "[Air Jordan 1 Retro High OG Chicago 3D Scan](https://sketchfab.com/3d-models/c4555969dd524b8c82bf65fcf08b80e8)" của 0awx (@0awx).
  - `converse-chuck-70-black.glb` — "[Converse Chuck Taylor All Star High black/white](https://sketchfab.com/3d-models/6af4fb59491740cb9b3a6361f4fdb019)" của SRUSH651 (@THE-OFFICIAL-SRUSH651).
  - Các sản phẩm còn lại chưa có mô hình 3D miễn phí đúng mẫu, đúng phối màu nên chưa gắn.
- Ảnh sản phẩm: [Unsplash](https://unsplash.com/license) và [Pexels](https://www.pexels.com/license/) (dùng miễn phí).
- Thư viện hiển thị 3D: [@google/model-viewer](https://github.com/google/model-viewer) (Apache License 2.0).
- Thư viện gửi email: [PHPMailer](https://github.com/PHPMailer/PHPMailer) (LGPL 2.1).
