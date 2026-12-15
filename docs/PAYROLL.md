# Cấu hình tiền công

TASK 07.3 triển khai nền tảng cấu hình Hourly Payroll, chưa triển khai Payroll Engine, chốt kỳ hoặc thanh toán.

## Phạm vi hiện tại

- `employee_pay_rates`: đơn giá theo giờ của nhân viên, tiền lưu Decimal, VND mặc định và khoảng hiệu lực không được chồng lấn.
- `pay_policies`, `pay_policy_versions`: chính sách và lịch sử phiên bản; phiên bản phát hành được xác nhận bởi người có quyền.
- `pay_policy_time_bands`: khung giờ dùng `FIXED_RATE` hoặc `BASE_MULTIPLIER`, hỗ trợ qua nửa đêm. Khi phát hành, khung phải phủ đủ 24 giờ và không chồng lấn.
- `pay_policy_assignments`: nền tảng gán chính sách theo nhân viên, phòng ban hoặc chức vụ, có ưu tiên và khoảng hiệu lực.
- `work_calendars`, `work_calendar_days`: danh mục ngày do doanh nghiệp xác nhận, không tự suy diễn ngày lễ hay ngày nghỉ cuối tuần.
- `overtime_policies`, `bonus_policies`, `allowance_policies`: cấu hình riêng, có trạng thái và ngày hiệu lực; các chính sách chưa được xác nhận không được coi là quyền lợi đã tính.

## Bảo mật và dữ liệu đầu vào

Các permission `pay-*`, `bonus-*`, `allowance-*`, `work-calendars.*`, `overtime-policies.*` và `payroll-preview.use` tách khỏi quyền nhân sự/chấm công. Chỉ scope `ALL` được phép ở các endpoint cấu hình hiện tại. Mô phỏng chỉ đọc cấu hình, không tạo payroll, không thay đổi attendance và không ghi thanh toán.

TASK 07.4 sẽ chịu trách nhiệm resolver hoàn chỉnh, phân đoạn giờ hợp lệ đã HR duyệt và Payroll Calculation Engine. Mức tiền, quy tắc OT, ngày lễ, bonus và phụ cấp thực tế vẫn cần doanh nghiệp xác nhận.

## Payroll Calculation Engine (TASK 07.4)

`PayrollCalculationService` chỉ đọc `attendance_records` có `status=APPROVED`, cắt theo khoảng kỳ, múi giờ `Asia/Ho_Chi_Minh`, ranh giới ngày, khung giờ, đơn giá và phiên bản chính sách có hiệu lực. Tiền được tính bằng BCMath, lưu snapshot cấu hình và từng phân đoạn trong `payroll_calculations`/`payroll_calculation_items`.

Kết quả có thể `PROVISIONAL`, `ERROR` hoặc `STALE`. OT, ngày lễ, Bonus và phụ cấp chưa có căn cứ xác nhận được ghi cảnh báo, không bị coi là 0 đồng và không được tuyên bố là bảng lương chính thức. Tính lại tạo kết quả mới, đánh dấu kết quả cũ `STALE`, không xóa lịch sử. Batch xử lý độc lập từng nhân viên.

## Timesheet & Earnings (TASK 07.5)

Timesheet không tạo bảng sao chép: dữ liệu giờ lấy từ `attendance_records`, còn tiền lấy từ `payroll_calculations` và `payroll_calculation_items`. Bảng công cá nhân tách thời gian đã duyệt, chờ duyệt, cần bổ sung và khoảng đang mở; khoảng đang mở và đề xuất điều chỉnh chưa duyệt chưa được cộng vào giờ hợp lệ.

Khi xem một tháng, hệ thống chỉ chọn một kết quả tính tiền hiện tại bao phủ toàn bộ khoảng tháng và loại bỏ `STALE`, `SUPERSEDED`, `FAILED`, `ERROR`; nếu không có kết quả bao phủ thì hiển thị chưa tính, không cộng các kết quả rời rạc hoặc chồng lấn. Chi tiết thu nhập đọc trực tiếp snapshot và các phân đoạn đã lưu, không tính lại ở Controller/Frontend. Kết quả `PROVISIONAL` chỉ là khoản đã xác định, không phải lương chính thức.

Các endpoint dùng `timesheets.view-own`, `earnings.view-own`, `timesheets.view`, `timesheets.view-detail`, `earnings.view-detail`; endpoint cá nhân tự xác định Employee từ tài khoản. Chưa triển khai chốt kỳ, thanh toán, xuất Excel hoặc phân bổ bonus/phụ cấp theo sự kiện.

Phần hoàn thiện FINALIZE tích hợp bảng công/thu nhập vào hồ sơ nhân viên khi có `timesheets.view-detail` và bổ sung tab chi phí nhân sự trong hồ sơ sự kiện khi có `event-labor-costs.view`. Dashboard chỉ nhận số liệu payroll khi người dùng có quyền tương ứng; không đưa dữ liệu tiền vào shared props chung. Khu vực `timesheet-issues` liệt kê khoảng mở, công chờ duyệt và kết quả tính lỗi/thời hiệu để chuyển sang quy trình hiện có.

## Payroll Closing (TASK 07.6)

Kỳ công được lưu trong `payroll_periods` theo một tháng duy nhất, khoảng `[starts_at, ends_at)`, với luồng `OPEN → REVIEWING → APPROVED → LOCKED`. `payroll_period_records` xác định nhân viên phát sinh giờ đã duyệt và tham chiếu một Payroll Calculation bao phủ toàn kỳ; không cộng các kết quả chồng lấn. Khi khóa, record lưu snapshot nhân viên, calculation và các phân đoạn, sau đó không cho tính lại/chốt lần hai.

`PayrollPeriodService` thực hiện đối soát và chặn xác nhận/khóa khi còn khoảng mở, công chưa duyệt, thiếu kết quả, kết quả `PROVISIONAL`/lỗi hoặc dữ liệu không hợp lệ. Điều chỉnh sau chốt nằm ở `payroll_adjustments`, không ghi đè snapshot. Thanh toán thủ công được tách trong `payroll_payments`, cho phép nhiều lần ghi nhận và chỉ hoạt động với kỳ `LOCKED`; không tự động chuyển khoản hoặc suy diễn tiền thực nhận.

Xuất báo cáo `.xlsx` chỉ cho kỳ đã khóa (hoặc báo cáo đối soát được yêu cầu rõ), sử dụng period records, giới hạn theo quyền và chống Formula Injection. Chính sách OT, Bonus, phụ cấp, thuế, bảo hiểm và khấu trừ chưa đủ căn cứ để chốt kỳ thực tế sẽ tiếp tục là lỗi chặn.
