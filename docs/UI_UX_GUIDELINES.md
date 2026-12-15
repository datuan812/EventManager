# Tiêu chuẩn giao diện EventManager

Tiêu chuẩn này áp dụng cho các màn hình mới và các màn hình đang được refactor. Việc áp dụng trên toàn bộ ứng dụng hiện chưa hoàn tất.

- Dùng semantic token trong `resources/css/app.css`; kiểm tra cả chế độ sáng, tối và System. Không bọc token chứa màu hoàn chỉnh trong `hsl()` hoặc `rgb()`.
- Dùng thang khoảng cách 4, 8, 12, 16, 20, 24, 32 và 40 px. Đảm bảo chữ và vùng tương tác dễ đọc, sử dụng trên thiết bị di động.
- Tái sử dụng component nút hiện có; hành động chính dùng primary, hành động phụ dùng secondary hoặc outline, hành động nguy hiểm dùng destructive. Nút biểu tượng cần tên truy cập và tooltip.
- Form CRUD thông thường phải mở trong modal khi tạo hoặc chỉnh sửa, không đặt trực tiếp trong danh sách và không tạo trang create/edit riêng. Trang chi tiết và workspace chuyên biệt vẫn có thể là trang riêng.
- Dialog cần header, nội dung cuộn độc lập, footer với nút hủy và lưu; hỗ trợ validation, loading, chống gửi lặp, cảnh báo thay đổi chưa lưu và điều hướng bàn phím.
- Form cần label gắn với input, thông báo lỗi gần trường, nhóm thông tin rõ ràng và lưới hai cột tự chuyển thành một cột trên mobile.
- Danh sách cần header, bộ lọc gọn, bảng có trạng thái loading/empty/error và phân trang backend; giữ bộ lọc khi chuyển trang.
- Trang hồ sơ dùng header, các tab rõ trạng thái active, thông tin và hành động theo quyền. Không hiển thị dữ liệu giả hoặc chức năng chưa triển khai.
- Ưu tiên component hiện có, đảm bảo focus, độ tương phản và `prefers-reduced-motion`; không tạo hệ theme hoặc phong cách riêng cho mỗi module.
