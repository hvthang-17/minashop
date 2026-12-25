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
│   │   │   ├── Admin/                 # Controller theo từng chức năng quản trị
│   │   │   ├── CartController.php     # Quản lý giỏ hàng
│   │   │   ├── CheckoutController.php # Đặt hàng và xác nhận đơn
│   │   │   ├── PaymentController.php  # Xử lý Return URL và IPN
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
2. Sao lưu cơ sở dữ liệu, chạy `php artisan config:clear`, kiểm tra `php artisan migrate:status`, rồi chạy `php artisan migrate`. Giữ nguyên APP_KEY để đọc được các liên kết thanh toán đã mã hóa.
3. Đăng ký IPN với VNPay tại `https://<ten-mien-cong-khai>/payment/vnpay-ipn` (GET). VNPay cần truy cập được địa chỉ này qua Internet. Trình duyệt quay về `/payment/vnpay-return` chỉ để hiển thị kết quả.
4. Thử thanh toán trên sandbox. Kiểm tra mã tham chiếu, số tiền và trạng thái trong chi tiết đơn. Khi IPN thành công, giao dịch chuyển sang approved. Khi IPN báo thất bại, đơn bị hủy và tồn kho được hoàn lại một lần.
5. Cấu hình `VNP_API_URL` và `VNP_MERCHANT_IP` theo môi trường và IP của máy chủ gọi API. Cấu hình mặc định dành cho Sandbox. Bật xác minh TLS và cài CA hợp lệ cho PHP.
6. Lệnh `composer run dev` khởi động cả bộ lập lịch. Nếu chạy riêng Laravel, dùng `php artisan schedule:work` khi phát triển hoặc cấu hình hệ điều hành chạy `php artisan schedule:run` mỗi phút trên máy chủ. Laravel chạy `vnpay:reconcile` mỗi 5 phút cho các liên kết quá 15 phút và yêu cầu hoàn tiền đang chờ. Kiểm tra lịch bằng `php artisan schedule:list`. Để truy vấn một đơn đang chờ, chạy `php artisan vnpay:reconcile --order=123` với mã đơn tương ứng.
7. Với lỗi mạng, chữ ký sai, mã 99 hoặc trạng thái chưa rõ, giữ hàng và đối soát trên cổng quản trị VNPay. Không gửi lại yêu cầu hoàn tiền khi chưa có kết quả cuối. Giao dịch cũ mang tên paypal thiếu mã tham chiếu cần đối soát riêng.

### Quy trình đơn hàng

- Đơn chờ xác nhận đi qua xác nhận, chuẩn bị hàng, đang giao và đã giao. Khách có thể hủy đơn COD chưa giao cho bên vận chuyển. Kho chỉ được cộng lại một lần.
- Trong chi tiết đơn khách hàng, tiếp tục thanh toán sẽ mở lại liên kết còn hạn. Khi VNPay xác nhận giao dịch lỗi, thanh toán lại tạo một lượt giao dịch mới trên cùng đơn sau khi kiểm tra giá, tồn kho và mã giảm giá.
- Tại chi tiết đơn quản trị, chỉ yêu cầu hoàn toàn bộ sau khi xác nhận hủy đơn chưa gửi hoặc nhận lại đủ hàng đã giao. Với COD, quản trị viên phải trả tiền cho khách trước khi ghi nhận. Với VNPay, chỉ hoàn kho khi cổng xác nhận hoàn tiền. Đơn đang vận chuyển chưa được hoàn trực tiếp.
- `CART_TAX_RATE` tính theo phần trăm sau giảm giá, mặc định 21. `CART_SHIPPING_FEE` và `CART_FREE_SHIPPING_FROM` tính bằng đồng. Mặc định phí bằng 0, ngưỡng bằng 0 nghĩa là không áp dụng ngưỡng. Ngưỡng dùng giá sau giảm trước thuế. Chạy lại config:clear sau khi sửa .env.
- Để trống giới hạn lượt dùng nếu không giới hạn. Đơn đang giữ chỗ cũng tính lượt dùng, đơn bị hủy trả lại lượt. Không thể khôi phục mã giảm giá của các đơn trước migration nếu trước đó chưa lưu mã.
- Khi nâng cấp, thông tin sản phẩm của đơn cũ được sao chép theo danh mục tại thời điểm migration. Sau khi đã có đơn mới, hãy phục hồi từ bản sao đã kiểm tra nếu cần quay lại phiên bản trước. Không dùng migrate:fresh trên dữ liệu thật.

Chạy kiểm thử với PHP có pdo_sqlite bằng `php vendor/phpunit/phpunit/phpunit tests/Feature/VnPayTest.php`. Xem [tài liệu ký dữ liệu và IPN của VNPay](https://sandbox.vnpayment.vn/apis/docs/chuyen-doi-thuat-toan/changeTypeHash.html).

## Vận hành cache, hàng đợi và kiểm thử

- Trang chủ và cửa hàng lưu danh mục, thương hiệu kèm số sản phẩm, slide và khoảng giá trong 5 phút. Khi cập nhật qua Eloquent, hệ thống xóa cache liên quan sau khi ghi thành công. Nếu sửa trực tiếp bằng SQL, có thể cần đợi hết thời hạn này. Khi đặt hàng, hệ thống kiểm tra lại giá và tồn kho trong cơ sở dữ liệu.
- Dùng `QUEUE_CONNECTION=database` và `CACHE_STORE=database` với các bảng do migration có sẵn tạo. Đặt `CACHE_PREFIX` riêng nếu nhiều ứng dụng dùng chung kho cache.
- `composer run dev` chạy cả worker và bộ lập lịch. Nếu chạy từng dịch vụ riêng, duy trì thêm `php artisan queue:work --tries=3` và `php artisan schedule:work`. Sau khi triển khai mã mới, dùng `php artisan queue:restart` để worker nạp lại mã.
- Email xác nhận đơn và cảm ơn đánh giá vào hàng đợi sau khi giao dịch được ghi nhận. Mỗi email có tối đa 3 lần thử, các lần thử lại cách 30 và 120 giây. Kiểm tra bằng `php artisan queue:failed`, xác minh tình trạng gửi trước khi chạy `php artisan queue:retry <uuid>`.
- Chạy `php vendor/bin/phpunit` để kiểm thử trên SQLite trong bộ nhớ và `npm run build` để kiểm tra tài nguyên giao diện. GitHub Actions chạy các kiểm tra này khi push hoặc mở pull request. CI dùng dữ liệu tạm và không cần khóa VNPay, Gemini hay SMTP thật.

## Sản phẩm, báo cáo và thông báo

- Khi nâng cấp, sao lưu dữ liệu trước khi chạy `php artisan migrate`. Các cột mới cho biến thể và lô hàng đều cho phép để trống. Không tự gán hạn sử dụng cho sản phẩm cũ.
- Trong trang thêm hoặc sửa sản phẩm, mở mục **Biến thể, lô hàng và thông tin mỹ phẩm**. Mỗi lô hoặc quy cách có SKU, giá và tồn kho riêng. Dùng cùng mã nhóm, danh mục và thương hiệu để liên kết các lựa chọn. Tạo SKU mới khi đổi lô để bảo toàn lịch sử và việc hoàn kho.
- Sản phẩm được bán đến hết ngày ghi trên bao bì theo giờ Việt Nam. Từ ngày tiếp theo, sản phẩm bị loại khỏi danh sách mua, gợi ý và sitemap. Trang chi tiết cũ vẫn mở được để xem thông tin. Việc đặt hàng và thanh toán lại đều kiểm tra lô và hạn dùng.
- Bảng quản trị tách giá trị đơn đặt khỏi tổng đơn đã thanh toán. Tổng thực nhận dựa trên giao dịch mới nhất đã duyệt, loại đơn hủy, trả hàng, yêu cầu hoàn tiền và giao dịch cần đối soát. Báo cáo dùng thời điểm kiểm tra thanh toán hoặc cập nhật giao dịch, không trừ phí ngân hàng. Cảnh báo hiển thị tối đa 5 sản phẩm có tồn kho từ 5 trở xuống, 10 lô đã hoặc sắp hết hạn trong 30 ngày và 10 đơn cần đối soát.
- Email theo dõi đơn được xếp hàng sau khi ghi nhận thay đổi trạng thái xử lý, giao hàng, hủy COD hoặc hoàn tiền. Duy trì queue worker theo hướng dẫn vận hành.
- `GEMINI_DAILY_LIMIT` giới hạn số lượt gọi Gemini của toàn ứng dụng mỗi ngày theo giờ Việt Nam, mặc định 500. Dùng cache dùng chung giữa các worker. Đặt bằng 0 để chỉ dùng gợi ý từ danh mục. Không cần khóa Gemini để hiển thị thẻ sản phẩm phù hợp.
- Sitemap tại `/sitemap.xml` dùng tên miền đang truy cập. Dùng URL công khai của cửa hàng khi khai báo sitemap.
