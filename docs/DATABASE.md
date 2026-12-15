# Database EventManager

MySQL `eventmanager` là database duy nhất, charset utf8mb4. Ứng dụng lưu các thời điểm theo UTC; khi hiển thị cần chuyển sang Asia/Ho_Chi_Minh. Không sử dụng tenant. Khóa chính nghiệp vụ hiện tại là `id` bigint tăng tự động, phù hợp với bảng users đã có. Mọi FK dưới đây tham chiếu `id` của bảng đích trừ khi ghi khác.

## Tài khoản và hệ thống

| Bảng | Mục đích và trường quan trọng |
|---|---|
| users | Tài khoản: name, username, email, password, status, must_change_password; username và email duy nhất. current_team_id là FK tới teams của bộ khởi tạo. |
| roles | Vai trò, code duy nhất, name. |
| permissions | Quyền, code duy nhất, name. |
| role_user | PK ghép (user_id, role_id); FK tới users và roles. |
| permission_role | PK ghép (role_id, permission_id, scope); FK tới roles và permissions. Một quyền có thể có nhiều scope. |
| company_settings | key duy nhất, value JSON cho thông tin công ty. |
| system_settings | key duy nhất, value JSON cho cấu hình hệ thống. |
| audit_logs | user_id tùy chọn, action, subject_type/subject_id, changes JSON, ip_address, created_at. subject là quan hệ đa hình, không có FK vật lý. Không lưu bí mật trong changes. |

## Nhân sự và sự kiện

| Bảng | Mục đích và FK |
|---|---|
| departments | Phòng ban: code duy nhất có thể null cho dữ liệu cũ, name, notes, status, head_employee_id tùy chọn trỏ employees; soft delete. |
| positions | Chức vụ: code duy nhất có thể null cho dữ liệu cũ, name, notes, status; soft delete. |
| employees | Hồ sơ nhân viên: code duy nhất có thể null cho dữ liệu cũ, user_id duy nhất tùy chọn, department_id, position_id, manager_id tự tham chiếu; tên, avatar_path, gender, date_of_birth, email, phone, address, notes, started_at, ended_at, employee_type, status; soft delete. |
| customers | Khách hàng: code duy nhất có thể null cho dữ liệu cũ, name, type, company_name, tax_number, website, status, email, phone, contact_name, address, notes; soft delete. |
| customer_contacts | Người liên hệ: customer_id, name, position, phone, email, is_primary, status, notes. Cột sinh active_primary_customer_id và unique index đảm bảo tối đa một liên hệ chính ACTIVE mỗi khách hàng. |
| venues | Địa điểm: mã duy nhất tùy chọn, tên, địa chỉ, liên hệ, sức chứa, trạng thái; soft delete. |
| events | Sự kiện: mã duy nhất tùy chọn, loại, customer_id, customer_contact_id, created_by tùy chọn, tên, trạng thái, starts_at, ends_at, mô tả, ghi chú; soft delete. customer_contact_id tham chiếu customer_contacts; created_by tham chiếu users. |
| event_locations | FK event_id, venue_id; cặp duy nhất. |
| event_schedules | FK event_id và event_location_id tùy chọn; tên, loại, trạng thái, mô tả, ghi chú, starts_at, ends_at. FK ghép đảm bảo địa điểm thuộc cùng sự kiện. |
| work_types | Danh mục loại công việc: code duy nhất, name, status, thứ tự, yêu cầu sự kiện. |
| attendance_logs | Nhật ký thao tác gốc: FK attendance_record_id, employee_id; hành động, thời điểm server, phương thức và kết quả xác minh, tọa độ và độ chính xác nếu dùng GPS. |
| attendance_settings | Cấu hình xác minh theo event_id duy nhất: phương thức, tọa độ, bán kính và ngưỡng cảnh báo. |
| attendance_qr_codes | Mã xác minh gắn event_id và event_location_id tùy chọn, chỉ lưu hash, hạn hiệu lực, thời gian thu hồi và created_by. |
| attendance_adjustments | Yêu cầu bổ sung: FK employee_id, work_type_id và tùy chọn attendance_record_id, event_id, event_schedule_id; thời gian đề xuất, lý do, trạng thái và cờ trùng. Không tự sửa bản ghi gốc. |

`AttendanceAdjustment` liên kết Eloquent tới loại công việc, sự kiện và lịch trình đề xuất; thông tin liên quan chỉ được hiển thị theo quyền truy cập.
| event_managers | FK event_id và employee_id; mỗi cặp duy nhất. |
| event_assignments | PK id, FK event_id, employee_id, department_id, position_id, assigned_by và event_location_id; duy nhất theo sự kiện và nhân viên. has_event_assignment phân biệt phân công cấp sự kiện với bản ghi cha chỉ phục vụ lịch trình; trạng thái, vai trò, thời gian dự kiến và ghi chú; FK ghép bảo đảm địa điểm thuộc sự kiện. |
| schedule_assignments | PK id; FK event_id, event_assignment_id, event_schedule_id, assigned_by; duy nhất theo cặp phân công và lịch trình. FK ghép bảo đảm phân công và lịch trình thuộc cùng sự kiện; trạng thái, vai trò, thời gian dự kiến và ghi chú. |
| event_tasks | FK event_id, employee_id, event_schedule_id, department_id, assigned_by; một người thực hiện tùy chọn. Mã duy nhất tùy chọn, tên, trạng thái, ưu tiên, bắt đầu dự kiến, hạn, hoàn thành thực tế, mô tả, ghi chú; FK ghép bảo đảm lịch trình thuộc sự kiện. |
| event_task_status_history | PK id; FK event_task_id, user_id; trạng thái trước/sau, ghi chú, thời điểm. |
| event_status_history | FK event_id, user_id tùy chọn; previous_status, status, ghi chú, created_at. |
| attendance_records | Khoảng làm việc thực tế: FK employee_id, work_type_id, event_id, event_schedule_id, event_assignment_id, event_task_id và event_location_id tùy chọn; starts_at, ends_at, location_name, source, status, warnings. open_employee_id là cột sinh duy nhất đảm bảo tối đa một khoảng đang mở cho mỗi nhân viên. |

`AttendanceRecord` liên kết đến nhân viên, sự kiện, loại công việc, lịch trình, công việc, địa điểm và các nhật ký gốc. Thời lượng được tính từ thời điểm bắt đầu/kết thúc; khoảng đang mở chỉ là thời gian tạm tính. Thống kê cắt theo ranh giới thời gian của khoảng xem mà không thay đổi dữ liệu gốc.

`attendance_records` có các trường xác nhận quản lý/HR, phiên bản hiện tại, ghi chú bổ sung và lý do từ chối. `attendance_adjustments` lưu snapshot gốc/đề xuất và thời điểm áp dụng. `attendance_approval_histories` là nhật ký bất biến cho từng bước xử lý, liên kết bản ghi hoặc yêu cầu, người thực hiện, trạng thái trước/sau, phiên bản và lý do. Đây là dữ liệu nền cho truy xuất giờ hợp lệ trong tương lai; chưa có bảng hay công thức Payroll.

TASK 07.3 bổ sung nhóm cấu hình tiền công: `employee_pay_rates` lưu đơn giá theo nhân viên và khoảng hiệu lực; `pay_policies`, `pay_policy_versions`, `pay_policy_time_bands` lưu chính sách, phiên bản và khung giờ FIXED_RATE/BASE_MULTIPLIER; `pay_policy_assignments` chuẩn bị phạm vi gán. `work_calendars`/`work_calendar_days` lưu lịch ngày do doanh nghiệp xác nhận; `overtime_policies`, `bonus_policies`, `allowance_policies` lưu cấu hình riêng. Các bảng dùng Decimal cho tiền/hệ số, không có bảng payroll và không seed mức tiền thực tế.

TASK 07.4 bổ sung `payroll_calculations` (một lần chạy, trạng thái, tổng thời gian, tổng tiền, snapshot/cảnh báo/lỗi và liên kết lần tính trước) cùng `payroll_calculation_items` (phân đoạn theo attendance, rate, multiplier, policy version và snapshot). Đây là kết quả tính toán có thể tính lại, không phải bảng lương chốt, không có thanh toán.

## Kho và thiết bị

| Bảng | Mục đích và FK |
|---|---|
| equipment_categories | Danh mục cây, parent_id tự tham chiếu tùy chọn; soft delete. |
| equipment_items | Danh mục thiết bị: equipment_category_id tùy chọn, code duy nhất, name, tracking_type, unit; soft delete. |
| equipment_assets | Thiết bị serial: equipment_item_id, warehouse_id tùy chọn, serial_number duy nhất, status, condition; soft delete. |
| equipment_asset_status_history | FK equipment_asset_id và changed_by tùy chọn; status, condition, notes, created_at ghi nhận lịch sử trạng thái serial. |
| warehouses | Kho, code duy nhất, name, address; soft delete. |
| stock_balances | FK warehouse_id và equipment_item_id; quantity decimal(18,3), duy nhất theo cặp kho và thiết bị. |
| stock_documents | Chứng từ: number duy nhất, type, status, source_warehouse_id, destination_warehouse_id, created_by; thời điểm và ghi chú. Hai FK kho và FK người tạo tùy chọn. |
| stock_document_items | FK stock_document_id, equipment_item_id, equipment_asset_id tùy chọn; quantity decimal(18,3). |
| stock_movements | FK warehouse_id, equipment_item_id, stock_document_item_id và equipment_asset_id tùy chọn; quantity_change decimal(18,3), occurred_at; index theo kho, thiết bị và thời gian. |
| event_equipment_requests | FK event_id, requested_by tùy chọn; trạng thái, ghi chú. |
| event_equipment_request_items | FK event_equipment_request_id, equipment_item_id; số lượng. |
| equipment_handovers | FK event_id, event_equipment_request_id, handed_over_by và received_by; ba FK sau tùy chọn. Thời điểm bàn giao và trạng thái. |
| equipment_handover_items | FK equipment_handover_id, equipment_item_id, equipment_asset_id tùy chọn; số lượng. |
| equipment_returns | FK equipment_handover_id, received_by tùy chọn; returned_at. Nhiều phiếu thu hồi có thể cùng tham chiếu một phiếu bàn giao. |
| equipment_return_items | FK equipment_return_id và equipment_handover_item_id; số lượng và condition. |
| equipment_inspections | FK event_id và inspected_by tùy chọn; inspected_at, phase, notes. |
| equipment_inspection_items | FK equipment_inspection_id, equipment_item_id, equipment_asset_id tùy chọn; số lượng, condition. |
| equipment_incidents | FK equipment_item_id; event_id, equipment_asset_id và reported_by tùy chọn; type, status, quantity, occurred_at. |

## Thuê ngoài

| Bảng | Mục đích và FK |
|---|---|
| suppliers | Nhà cung cấp: name, email, phone, address; soft delete. |
| equipment_rentals | FK supplier_id, event_id tùy chọn; number duy nhất, status, starts_at, due_at, returned_at, total_cost decimal(18,2). |
| equipment_rental_items | FK equipment_rental_id, equipment_item_id tùy chọn; description, quantity decimal(18,3), cost decimal(18,2). |

## Bảng hạ tầng có sẵn

`migrations`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `passkeys` là hạ tầng Laravel/Fortify. `teams`, `team_members`, `team_invitations` và users.current_team_id thuộc bộ khởi tạo đã có, được giữ lại để không phá mã hoặc dữ liệu hiện hữu; chúng không phải mô hình phân vùng dữ liệu nghiệp vụ EventManager. `team_members` liên kết teams/users, `team_invitations` liên kết teams/users.

## Quan hệ tổng thể

```mermaid
erDiagram
    USERS }o--o{ ROLES : role_user
    ROLES }o--o{ PERMISSIONS : permission_role
    USERS o|--o| EMPLOYEES : account
    DEPARTMENTS o|--o{ EMPLOYEES : contains
    POSITIONS o|--o{ EMPLOYEES : classifies
    CUSTOMERS o|--o{ EVENTS : owns
    CUSTOMERS ||--o{ CUSTOMER_CONTACTS : contacts
    EVENTS ||--o{ EVENT_LOCATIONS : contains
    VENUES ||--o{ EVENT_LOCATIONS : hosts
    EVENTS ||--o{ EVENT_SCHEDULES : schedules
    EVENT_LOCATIONS o|--o{ EVENT_SCHEDULES : location
    EVENTS }o--o{ EMPLOYEES : assignments_and_managers
    EVENT_ASSIGNMENTS ||--o{ SCHEDULE_ASSIGNMENTS : schedules
    EVENT_SCHEDULES ||--o{ SCHEDULE_ASSIGNMENTS : assigned
    EMPLOYEES ||--o{ ATTENDANCE_RECORDS : records
    EVENTS ||--o{ EVENT_TASKS : tasks
    EVENT_TASKS ||--o{ EVENT_TASK_STATUS_HISTORY : history
    EQUIPMENT_CATEGORIES o|--o{ EQUIPMENT_ITEMS : groups
    EQUIPMENT_ITEMS ||--o{ EQUIPMENT_ASSETS : serials
    EQUIPMENT_ASSETS ||--o{ EQUIPMENT_ASSET_STATUS_HISTORY : history
    WAREHOUSES ||--o{ STOCK_BALANCES : holds
    EQUIPMENT_ITEMS ||--o{ STOCK_BALANCES : balances
    STOCK_DOCUMENTS ||--o{ STOCK_DOCUMENT_ITEMS : contains
    STOCK_DOCUMENT_ITEMS o|--o{ STOCK_MOVEMENTS : records
    EVENTS ||--o{ EVENT_EQUIPMENT_REQUESTS : requests
    EVENT_EQUIPMENT_REQUESTS ||--o{ EVENT_EQUIPMENT_REQUEST_ITEMS : contains
    EVENTS ||--o{ EQUIPMENT_HANDOVERS : handovers
    EQUIPMENT_HANDOVERS ||--o{ EQUIPMENT_HANDOVER_ITEMS : contains
    EQUIPMENT_HANDOVERS ||--o{ EQUIPMENT_RETURNS : returns
    EQUIPMENT_RETURNS ||--o{ EQUIPMENT_RETURN_ITEMS : contains
    EQUIPMENT_HANDOVER_ITEMS ||--o{ EQUIPMENT_RETURN_ITEMS : returned
    EQUIPMENT_INSPECTIONS ||--o{ EQUIPMENT_INSPECTION_ITEMS : contains
    EQUIPMENT_ITEMS ||--o{ EQUIPMENT_INCIDENTS : incidents
    SUPPLIERS ||--o{ EQUIPMENT_RENTALS : rents
    EQUIPMENT_RENTALS ||--o{ EQUIPMENT_RENTAL_ITEMS : contains
```

## Ràng buộc và nghiệp vụ chưa chốt

Các FK nghiệp vụ chủ yếu dùng RESTRICT để bảo toàn lịch sử. FK bảng phân quyền dùng CASCADE cho liên kết. Bản ghi danh mục chính hỗ trợ soft delete; unique vẫn áp dụng cho bản ghi đã xóa mềm. Các dòng nghiệp vụ dùng số lượng decimal; tiền dùng decimal(18,2). Một số quy tắc xuyên dòng chưa có ràng buộc vật lý: tổng số thu hồi không vượt bàn giao, serial thuộc đúng loại thiết bị, số lượng serial, số lượng dương, và đồng nhất sự kiện giữa phiếu liên quan. Các nghiệp vụ sau này cần xác thực, khóa dữ liệu và ghi đồng thời bằng transaction; schema chưa tự thực hiện ghi sổ.

Cần thống nhất danh mục status/type/condition, đơn vị và độ chính xác số lượng, thời điểm ghi sổ, duyệt/hủy chứng từ, chuyển kho, kiểm kê, hoàn trả và xử lý mất/hỏng/tiêu hao; chính sách trạng thái serial, ghi nhận thuê và chi phí; phạm vi quyền, nội dung và thời hạn lưu audit. Chính sách chấm công đã được thống nhất một phần tại [ATTENDANCE.md](ATTENDANCE.md); quy tắc OT chi tiết còn cần HR xác nhận, chưa được triển khai.

### TASK 07.6 — Payroll Closing

Các bảng bổ sung gồm `payroll_periods` (kỳ công và trạng thái), `payroll_period_records` (danh sách nhân viên, tham chiếu calculation và snapshot khóa), `payroll_adjustments` (điều chỉnh tham chiếu sau chốt) và `payroll_payments` (ghi nhận thanh toán thủ công). `payroll_periods` unique theo năm/tháng; record unique theo kỳ/nhân viên. Snapshot được lưu JSON khi chuyển `LOCKED`; không sửa migration payroll đã chạy và không xóa dữ liệu kỳ đã khóa.

### TASK 08.1 — Equipment Catalog

Migration `2026_12_15_070000_extend_equipment_catalog` mở rộng `equipment_categories` và `equipment_items` hiện có, đồng thời tạo `equipment_units`, `equipment_type_specifications`, `equipment_kits` và `equipment_kit_components`. `equipment_items` tiếp tục là chủng loại thiết bị và giữ quan hệ cũ với asset, stock, request, handover, inspection, incident và rental; TASK 08.1 không tạo tồn kho hoặc asset mới.
### Warehouse Management (TASK 08.2)

The executed migration `2026_12_15_080000_extend_warehouse_management` extends `warehouses` with contact/profile/status/audit actor fields and creates `warehouse_locations` and `warehouse_staff_assignments`. Locations use a same-warehouse parent hierarchy with a unique `(warehouse_id, code)` constraint. This task does not create or change stock balances, stock movements, assets, or stock documents.
### Equipment Asset & QR (TASK 08.3)

Migration `2026_12_15_090000_extend_equipment_assets_for_qr` reuses `equipment_assets`; no duplicate asset table is created. Asset records remain independent from stock transactions and physical warehouse location until later tasks.
