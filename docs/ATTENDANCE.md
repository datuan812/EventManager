# Nghiệp vụ chấm công và tiền công cho TASK 07

## 19. Nghiệp vụ TASK 07 đã được người dùng thống nhất

Đây là thông tin nghiệp vụ chính thức cần lưu vào tài liệu dự án để sử dụng trong TASK 07.

Chưa triển khai code chấm công trong TASK 06.

TASK 07.1 ở trạng thái REVIEW, chưa được người dùng nghiệm thu. TASK 07.2 đang ở trạng thái REVIEW. Migration đã mở rộng `attendance_records`, bổ sung nhật ký chấm công, danh mục loại công việc, cấu hình xác minh, mã QR dạng hash, yêu cầu bổ sung và lịch sử phê duyệt. Luồng duyệt hai bước là `PENDING_MANAGER` → `PENDING_HR` → `APPROVED`; yêu cầu bổ sung có thể chuyển sang `NEEDS_CORRECTION` hoặc `REJECTED`. Người duyệt, phiên bản, lý do và dữ liệu trước/sau điều chỉnh được lưu trong transaction; khoảng mở, khoảng trùng và tự duyệt bị từ chối. Không triển khai tính tiền, OT hay khóa kỳ công.

Các endpoint quản lý/HR hỗ trợ xác nhận, phê duyệt, trả về quản lý, yêu cầu bổ sung, từ chối, lịch sử và xác nhận hàng loạt. Giao diện quản lý chấm công hiển thị thao tác theo trạng thái; dữ liệu hiển thị vẫn tuân thủ scope. Chưa kiểm tra camera/GPS thực, đồng thời bằng hai kết nối hoặc toàn bộ tổ hợp quyền trên trình duyệt; các kiểm tra frontend dùng response mô phỏng không phải E2E.

TASK 07.3 tách cấu hình tiền công khỏi dữ liệu chấm công: chỉ các khoảng giờ hợp lệ đã HR duyệt mới là đầu vào tương lai. Hiện có thể cấu hình đơn giá nhân viên, chính sách/phiên bản/khung giờ, mô phỏng FIXED_RATE hoặc BASE_MULTIPLIER; chưa có Payroll Engine, OT tính tiền, chốt kỳ hay thanh toán.

### 19.1. Mô hình chấm công

- Kết hợp Check-in/Check-out và khai báo bổ sung.
- Ghi nhận khoảng thời gian làm việc thực tế.
- Cho phép nhiều khoảng làm việc trong ngày.
- Hỗ trợ làm việc qua ngày.
- Không tự động kết thúc khi qua 00:00.
- Không tính công theo ca tiêu chuẩn.
- Không quy đổi số giờ thành ngày công.
- Không bắt buộc đủ 8 hoặc 12 tiếng mới được tính tiền công.
- Không mặc định trên 12 tiếng mới tính OT.
- Không tự động trừ giờ nghỉ.
- Không tính trùng các khoảng thời gian làm việc.

### 19.2. Phạm vi làm việc

Cho phép chấm công:

- Theo sự kiện.
- Theo lịch trình.
- Theo công việc.
- Tại kho.
- Tại văn phòng.
- Khi vận chuyển.
- Khi khảo sát.
- Các công việc khác không thuộc sự kiện.

Không bắt buộc mọi bản ghi chấm công phải liên kết với Event Assignment.

Phạm vi và phương thức xác minh chấm công có thể cấu hình theo sự kiện.

### 19.3. Tính tiền công

Sử dụng Hourly Payroll.

Tiền công được tính theo thời gian làm việc thực tế trong từng khung giờ.

Admin được cấu hình:

- Đơn giá cơ bản riêng từng nhân viên.
- Các khung giờ tính tiền.
- Số lượng khung giờ.
- Thời gian bắt đầu và kết thúc khung giờ.
- Đơn giá cố định hoặc hệ số theo lương cơ bản.
- Chính sách bonus.
- Chính sách phụ cấp.
- Chính sách ngày nghỉ và ngày lễ.
- Ngày hiệu lực.
- Lịch sử thay đổi chính sách.

Ví dụ minh họa:

- 06:00 – 22:00: 50.000đ/h.
- 22:00 – 00:00: 65.000đ/h.
- 00:00 – 06:00: 80.000đ/h.

Nhân viên làm từ 15:00 đến 04:00 hôm sau:

- 7 giờ × 50.000đ = 350.000đ.
- 2 giờ × 65.000đ = 130.000đ.
- 4 giờ × 80.000đ = 320.000đ.

Tổng thời gian: 13 giờ.

Tiền theo khung giờ: 800.000đ, chưa bao gồm bonus, phụ cấp và các khoản bổ sung bắt buộc nếu phát sinh.

Các mức tiền trên chỉ là ví dụ, không hardcode và không tự động áp dụng vào Database.

### 19.4. OT và quyền lợi nhân viên

Không sử dụng định mức ca làm việc để quy đổi ngày công.

Tách việc tính tiền theo khung giờ khỏi việc xác định và bảo đảm quyền lợi OT, làm đêm, ngày nghỉ và ngày lễ theo quy định áp dụng.

Admin có thể cấu hình chính sách có lợi hơn cho nhân viên nhưng không được vô hiệu hóa quyền lợi bắt buộc.

Các quy tắc OT chi tiết cần được xác nhận với HR trước khi triển khai TASK 07.

### 19.5. Duyệt công

Quy trình:

1. Nhân viên ghi nhận giờ làm.
2. Nhân viên gửi yêu cầu điều chỉnh nếu cần.
3. Quản lý sự kiện xác nhận.
4. HR duyệt.
5. Hệ thống tổng hợp tiền công.
6. Chốt bảng công hằng tháng.

Công việc ngoài sự kiện cần có người xác nhận phù hợp với cơ cấu quản lý.

Không mặc định quyền xác nhận công đồng nghĩa với quyền xem lương.

### 19.6. Yêu cầu tích hợp với TASK 06

Dữ liệu phân công cần hỗ trợ xác định:

- Nhân viên.
- Sự kiện.
- Lịch trình.
- Công việc.
- Người phụ trách.
- Phạm vi quản lý.
- Thời gian dự kiến.
- Địa điểm.

Phân công chỉ là dữ liệu tham chiếu.

Không tự động tạo bản ghi chấm công từ phân công.

Không tự động tính tiền từ thời gian dự kiến.

Không bắt buộc nhân viên phải có phân công trước mới được ghi nhận giờ làm thực tế.

Không tạo các bảng ca sáng, ca chiều, ca tối hoặc định mức ngày công chỉ để chuẩn bị cho TASK 07.

Lưu đặc tả nghiệp vụ này vào docs/ATTENDANCE.md hoặc tài liệu nghiệp vụ chấm công hiện có nếu phù hợp.

Cập nhật AGENT.md để tham chiếu tài liệu.

