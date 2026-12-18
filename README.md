<p align="center">
  <img src="public/assets/images/logo.png" alt="Mina Shop Logo" width="200">
</p>

<h1 align="center">Mina Shop - Website Bán Mỹ Phẩm E-Commerce</h1>

<p align="center">
  Nền tảng thương mại điện tử chuyên cung cấp mỹ phẩm và sản phẩm chăm sóc cá nhân, tích hợp trợ lý AI tư vấn sản phẩm thông minh và hệ thống thanh toán trực tuyến đa dạng.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 11">
  <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/Bootstrap-5.x-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap 5">
  <img src="https://img.shields.io/badge/Vite-5.x-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite">
  <img src="https://img.shields.io/badge/Google%20Gemini-AI-4285F4?style=for-the-badge&logo=google&logoColor=white" alt="Gemini AI">
</p>

---

## 🌟 Tổng Quan Dự Án

**Mina Shop** là hệ thống thương mại điện tử bán mỹ phẩm hoàn chỉnh được phát triển trên nền tảng **Laravel 11**. Dự án thiết kế giao diện hiện đại, tối ưu trải nghiệm người dùng (UX/UI) và cung cấp đầy đủ các tính năng mua sắm trực tuyến cho khách hàng cùng trang quản trị (Admin Dashboard) mạnh mẽ.

> [!NOTE]
> Dự án tích hợp **Trợ lý AI (Google Gemini 2.0)** tự động đọc thông tin sản phẩm và tư vấn trực tiếp cho khách hàng theo thời gian thực dựa trên dữ liệu cửa hàng.

---

## ✨ Tính Năng Nổi Bật

### 🛒 Dành Cho Khách Hàng (Client Side)
* **Trang chủ & Banner tương tác**: Hiển thị slide banner khuyến mãi, thương hiệu đối tác, danh mục mỹ phẩm nổi bật và sản phẩm bán chạy.
* **Danh mục & Tìm kiếm sản phẩm**:
  * Tìm kiếm từ khóa thông minh.
  * Lọc sản phẩm theo thương hiệu (Brand) và danh mục (Category).
  * Trình xem chi tiết sản phẩm đầy đủ thông tin, thông số, hình ảnh và đánh giá/bình luận.
* **Giỏ hàng & Danh sách yêu thích (Cart & Wishlist)**:
  * Quản lý giỏ hàng: thêm/bớt/xóa sản phẩm, cập nhật số lượng.
  * Danh sách yêu thích (Wishlist) cho phép lưu sản phẩm và chuyển nhanh sang giỏ hàng.
  * Áp dụng mã giảm giá (Coupon) trực tiếp vào đơn hàng.
* **Thanh toán đa dạng (Multi-Payment Gateways)**:
  * Thanh toán khi nhận hàng (COD).
  * Thanh toán qua cổng **VNPay** (kèm xử lý IPN và Return URL).
* **Quản lý tài khoản & Đơn hàng**:
  * Theo dõi lịch sử mua hàng và chi tiết từng đơn hàng.
  * Cập nhật trạng thái đơn hàng (Chờ xử lý, Đang giao, Đã giao, Đã hủy).
  * Cho phép người dùng chủ động hủy đơn hàng khi đơn chưa được xử lý.
* **Trợ lý AI tư vấn mỹ phẩm (Gemini AI Chatbot)**:
  * Chatbot thông minh tích hợp trên website.
  * Tự động phân tích sản phẩm sẵn có trong kho để đưa ra lời khuyên phù hợp cho khách hàng.
  * Hỗ trợ lưu lịch sử trò chuyện cho cả khách hàng vãng lai (Guest Token) và tài khoản đã đăng nhập.

### 🛡️ Dành Cho Quản Trị Viên (Admin Dashboard)
* **Thống kê & Báo cáo (Analytics)**: Biểu đồ doanh thu, tổng số đơn hàng, tổng sản phẩm và người dùng hệ thống.
* **Quản lý thương hiệu & Danh mục**: Thêm, sửa, xóa các danh mục mỹ phẩm và thương hiệu đối tác.
* **Quản lý sản phẩm (Products Management)**:
  * Thêm/chỉnh sửa/xóa sản phẩm với nhiều hình ảnh.
  * Xử lý tối ưu kích thước ảnh tải lên bằng `Intervention Image`.
  * Quản lý tồn kho, giá bán niêm yết và giá khuyến mãi.
* **Quản lý mã giảm giá (Coupons)**: Tạo mã giảm giá theo số tiền cố định hoặc phần trăm, đặt hạn sử dụng và số lượt dùng.
* **Quản lý đơn hàng (Orders Management)**: Xem chi tiết thông tin giao hàng, danh sách sản phẩm đã mua và cập nhật trạng thái xử lý đơn.
* **Quản lý Banner Slider**: Tùy chỉnh danh sách ảnh slider hiển thị trên trang chủ.
* **Quản lý phản hồi & Người dùng**: Xem tin nhắn liên hệ từ khách hàng và danh sách người dùng đăng ký.

---

## 🛠️ Công Nghệ Sử Dụng

* **Core Framework**: [Laravel 11.x](https://laravel.com) (PHP 8.2+)
* **Database**: MySQL / SQLite
* **Frontend**: Bootstrap 5, Sass, Axios, Tailwind CSS, Vite
* **AI Integration**: Google Gemini API (`gemini-2.0-flash`)
* **Thanh toán**: Cổng VNPay, PayPal SDK (`paypal/paypal-checkout-sdk`)
* **Thư viện nổi bật**:
  * `surfsidemedia/shoppingcart`: Quản lý giỏ hàng & wishlist.
  * `intervention/image-laravel`: Xử lý và nén hình ảnh sản phẩm.
  * `guzzlehttp/guzzle`: Gọi HTTP Request dịch vụ bên ngoài.

---

## 🚀 Hướng Dẫn Cài Đặt

### Yêu Cầu Hệ Thống
* **PHP**: `>= 8.2` (cần bật các extension `pdo`, `mbstring`, `openssl`, `curl`, `gd`)
* **Composer**: `>= 2.x`
* **Node.js**: `>= 18.x` & **npm**
* **Database**: MySQL `>= 8.0` hoặc SQLite

### Các Bước Cài Đặt

1. **Clone repository về máy local**:
   ```bash
   git clone https://github.com/your-username/laravel11ecommerce.git
   cd laravel11ecommerce
   ```

2. **Cài đặt các gói phụ thuộc PHP (Composer)**:
   ```bash
   composer install
   ```

3. **Cài đặt các gói phụ thuộc JavaScript (NPM)**:
   ```bash
   npm install
   ```

4. **Cấu hình môi trường (`.env`)**:
   Sao chép file `.env.example` thành `.env`:
   ```bash
   cp .env.example .env
   ```

5. **Tạo Application Key**:
   ```bash
   php artisan key:generate
   ```

6. **Cấu hình Cơ sở dữ liệu trong file `.env`**:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=mina_shop
   DB_USERNAME=root
   DB_PASSWORD=
   ```

7. **Chạy Migration & Seed dữ liệu (nếu có)**:
   ```bash
   php artisan migrate --seed
   ```

8. **Tạo liên kết lưu trữ tệp (Storage Link)**:
   ```bash
   php artisan storage:link
   ```

9. **Biên dịch Frontend Assets**:
   * Dành cho môi trường phát triển:
     ```bash
     npm run dev
     ```
   * Dành cho môi trường Production:
     ```bash
     npm run build
     ```

10. **Khởi chạy ứng dụng**:
    ```bash
    php artisan serve
    ```
    Truy cập website tại: `http://127.0.0.1:8000`

---

## ⚙️ Cấu Hình Biến Môi Trường

Dưới đây là các biến môi trường quan trọng cần cấu hình bổ sung trong tệp `.env`:

> [!IMPORTANT]
> Để tính năng **Trợ lý AI Chatbot** và các cổng **Thanh toán trực tuyến** hoạt động chính xác, vui lòng khai báo đầy đủ các khóa API bên dưới.

```env
# Cấu hình Google Gemini AI Chatbot
GOOGLE_GEMINI_API_KEY=your_gemini_api_key_here

# Cấu hình Thanh toán VNPay
VNP_TMN_CODE=your_vnpay_tmn_code
VNP_HASH_SECRET=your_vnpay_hash_secret
VNP_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNP_RETURN_URL="${APP_URL}/payment/vnpay-return"

# Cấu hình Thanh toán PayPal
PAYPAL_CLIENT_ID=your_paypal_client_id
PAYPAL_SECRET=your_paypal_secret
PAYPAL_MODE=sandbox # Hoặc live
```

---

## 📂 Cấu Trúc Thư Mục Chính

```text
laravel11ecommerce/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AdminController.php    # Quản lý chức năng Admin
│   │   │   ├── CartController.php     # Quản lý giỏ hàng & thanh toán
│   │   │   ├── ChatController.php     # Xử lý Chatbot AI Gemini
│   │   │   ├── HomeController.php     # Trang chủ, liên hệ, tìm kiếm
│   │   │   ├── ShopController.php     # Danh mục & chi tiết sản phẩm
│   │   │   ├── UserController.php     # Quản lý tài khoản cá nhân
│   │   │   └── WishlistController.php # Quản lý danh sách yêu thích
│   │   └── Middleware/
│   │       └── AuthAdmin.php          # Phân quyền truy cập trang Admin
│   └── Models/                        # Các Model (Product, Category, Order, ChatMessage, ...)
├── database/
│   ├── migrations/                    # Cơ sở dữ liệu migrations
│   └── seeders/                       # Dữ liệu khởi tạo mẫu
├── resources/
│   ├── views/                         # Giao diện Blade Templates
│   ├── sass/                          # Style SCSS
│   └── js/                            # JavaScript nguồn
├── routes/
│   └── web.php                        # Định tuyến chính của ứng dụng
└── public/
    └── assets/                        # Tài nguyên tĩnh (CSS, JS, Images, Logo)
```


## Triển khai VNPay 2.1.0

1. Cấu hình các biến VNP trong .env bằng thông tin đúng môi trường. Đặt APP_URL và VNP_RETURN_URL cùng tên miền với trang thanh toán để duy trì phiên đăng nhập. Nếu khóa từng được lưu trong mã nguồn, hãy đổi khóa trước khi triển khai.
2. Sao lưu dữ liệu, chạy `php artisan config:clear` và `php artisan migrate --path=database/migrations/2026_12_18_000001_add_vnpay_to_transactions.php` trên hệ thống đã có bảng transactions. Với cơ sở dữ liệu mới, chạy `php artisan migrate`.
3. Đăng ký IPN với VNPay tại `https://<ten-mien-cong-khai>/payment/vnpay-ipn` (GET). VNPay cần truy cập được địa chỉ này qua Internet. Trình duyệt quay về `/payment/vnpay-return` chỉ để hiển thị kết quả.
4. Thử thanh toán trên sandbox. Kiểm tra mã tham chiếu, số tiền và trạng thái trong chi tiết đơn. Khi IPN thành công, giao dịch chuyển sang approved. Khi IPN báo thất bại, đơn bị hủy và tồn kho được hoàn lại một lần.
5. Liên kết thanh toán có hạn 15 phút. Nếu không nhận IPN, đơn vẫn giữ hàng. Đối soát theo vnp_ref trên cổng quản trị VNPay, kiểm tra kết nối và yêu cầu gửi lại IPN trước khi xử lý đơn. Giao dịch cũ lưu dưới tên paypal không có mã tham chiếu mới và cần đối soát riêng. Hoàn tiền qua VNPay cần xử lý riêng.

Chạy kiểm thử với PHP có pdo_sqlite bằng `php vendor/phpunit/phpunit/phpunit tests/Feature/VnPayTest.php`. Xem [tài liệu ký dữ liệu và IPN của VNPay](https://sandbox.vnpayment.vn/apis/docs/chuyen-doi-thuat-toan/changeTypeHash.html).
