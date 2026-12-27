# HƯỚNG DẪN CÀI ĐẶT LOCAL SERVICE MAP

## 1. Giới thiệu

Local Service Map là hệ thống website hỗ trợ tìm kiếm, tra cứu và hiển thị vị trí các cơ sở dịch vụ tại địa phương thông qua bản đồ trực tuyến.

Tài liệu này hướng dẫn cài đặt và chạy hệ thống trên máy tính sử dụng XAMPP.

## 2. Yêu cầu môi trường

Các phần mềm cần thiết:

- XAMPP (Apache, PHP, MySQL).
- Trình duyệt Google Chrome hoặc Microsoft Edge.
- Git (nếu tải mã nguồn bằng Git).
- Kết nối Internet để sử dụng bản đồ trực tuyến.

## 3. Tải mã nguồn

Clone repository bằng lệnh:

```bash
git clone https://github.com/<username>/csn-da24ttc-thachthanhliem-local-service-map.git
```

Hoặc tải mã nguồn dưới dạng ZIP từ GitHub và giải nén.

Sao chép thư mục dự án vào:

```text
C:\xampp\htdocs\
```

Đổi tên thư mục thành:

```text
local-service-map
```

## 4. Khởi động XAMPP

1. Mở XAMPP Control Panel.
2. Khởi động Apache.
3. Khởi động MySQL.
4. Kiểm tra hai dịch vụ hoạt động bình thường.

## 5. Tạo cơ sở dữ liệu

1. Mở trình duyệt.
2. Truy cập:

```text
http://localhost/phpmyadmin
```

3. Tạo cơ sở dữ liệu với tên:

```text
local_service_map
```

4. Chọn cơ sở dữ liệu vừa tạo.
5. Chọn chức năng Import.
6. Chọn tập tin SQL trong thư mục:

```text
setup/database/local_service_map.sql
```

7. Nhấn Import để nhập dữ liệu.

## 6. Cấu hình kết nối cơ sở dữ liệu

Mở tập tin cấu hình:

```text
src/config/database.php
```

Cập nhật thông tin kết nối phù hợp với môi trường XAMPP:

- Host: localhost
- Database: local_service_map
- Username: root
- Password: Để trống nếu sử dụng cấu hình XAMPP mặc định.

Kiểm tra lại thông tin kết nối trước khi chạy website.

## 7. Chạy chương trình

Mở trình duyệt và truy cập:

```text
http://localhost/local-service-map/
```

Các chức năng chính của hệ thống:

- Trang chủ.
- Danh mục dịch vụ.
- Bản đồ cơ sở dịch vụ.
- Tìm kiếm dịch vụ.
- Dịch vụ gần vị trí hiện tại.
- Xem thông tin chi tiết cơ sở.
- Chỉ đường đến cơ sở dịch vụ.
- Trang quản trị hệ thống