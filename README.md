# LOCAL SERVICE MAP – HỆ THỐNG BẢN ĐỒ TRA CỨU DỊCH VỤ ĐỊA PHƯƠNG

## 1. Giới thiệu đề tài

Local Service Map là hệ thống website hỗ trợ người dùng tìm kiếm, tra cứu và xác định vị trí các cơ sở cung cấp dịch vụ tại địa phương thông qua bản đồ trực tuyến.

Hệ thống được xây dựng nhằm giúp người dùng dễ dàng tiếp cận thông tin các cơ sở dịch vụ, xem vị trí, tìm kiếm theo danh mục, tra cứu dịch vụ gần vị trí hiện tại và hỗ trợ chỉ đường đến cơ sở mong muốn.

## 2. Công nghệ sử dụng

- PHP: Xây dựng chức năng xử lý phía máy chủ.
- MySQL: Quản lý và lưu trữ dữ liệu.
- HTML5, CSS3, JavaScript: Xây dựng giao diện website.
- Bootstrap 5: Thiết kế giao diện responsive.
- Leaflet: Hiển thị bản đồ trực tuyến.
- OpenStreetMap: Cung cấp dữ liệu bản đồ.
- OSRM: Hỗ trợ tính toán tuyến đường.

## 3. Chức năng chính

- Hiển thị bản đồ các cơ sở dịch vụ tại Trà Vinh.
- Tìm kiếm cơ sở dịch vụ theo tên và từ khóa.
- Lọc cơ sở theo danh mục và khu vực.
- Xem thông tin chi tiết cơ sở dịch vụ.
- Tìm kiếm các cơ sở dịch vụ gần vị trí hiện tại.
- Tính khoảng cách giữa người dùng và cơ sở dịch vụ.
- Hỗ trợ chỉ đường đến cơ sở dịch vụ.
- Quản lý danh mục và thông tin cơ sở dịch vụ.
- Quản lý tài khoản và phân quyền quản trị.

## 4. Cấu trúc thư mục

- `setup/`: Chứa dữ liệu và hướng dẫn cài đặt hệ thống.
- `src/`: Chứa mã nguồn chương trình.
- `progress-report/`: Chứa các báo cáo tiến độ hàng tuần.
- `thesis/`: Chứa tài liệu đồ án.
- `soft/`: Chứa phần mềm liên quan.
- `docker/`: Chứa tập tin triển khai Docker nếu có.

## 5. Hướng dẫn cài đặt

### Yêu cầu hệ thống

- XAMPP.
- PHP.
- MySQL.
- Trình duyệt web.
- Git.

### Các bước cài đặt

1. Cài đặt XAMPP.
2. Sao chép mã nguồn vào thư mục `htdocs`.
3. Khởi động Apache và MySQL.
4. Truy cập phpMyAdmin.
5. Tạo cơ sở dữ liệu `local_service_map`.
6. Import tập tin SQL trong thư mục `setup/database/`.
7. Cấu hình kết nối cơ sở dữ liệu.
8. Truy cập website thông qua trình duyệt.

## 6. Thông tin sinh viên

- Họ và tên: Thạch Thanh Liêm.
- Ngành học: Công nghệ thông tin.
- Trường: Đại học Trà Vinh.
- Đề tài: Local Service Map – Hệ thống bản đồ tra cứu dịch vụ địa phương.

## 7. Liên hệ

- Email: [Địa chỉ email sinh viên]
- Điện thoại: [Số điện thoại sinh viên]

## 8. Tiến độ thực hiện

Các báo cáo tiến độ và lịch sử cập nhật dự án được lưu trữ trong thư mục `progress-report/` và lịch sử commit của GitHub Repository.