# EventManager — Hồ sơ dự án

## 1. Tổng quan
EventManager là hệ thống quản trị nội bộ cho một công ty tổ chức và vận hành sự kiện, concert, chương trình biểu diễn. Mục tiêu là quản lý tập trung nhân sự, lịch sự kiện, phân công, chấm công, thiết bị, kho và báo cáo. Đây là dự án mới thay thế nền tảng NestJS/PostgreSQL của dự án cũ; không mặc định chuyển dữ liệu hoặc tái sử dụng mã backend cũ.

## 2. Công nghệ và kiến trúc đề xuất
- Laravel, PHP, Composer; phiên bản chọn theo môi trường thực tế.
- Vue 3 Composition API, TypeScript, Inertia.js, Vite, npm.
- MySQL 8.x chạy qua Laragon (phiên bản thực tế cần xác minh), Eloquent ORM, migrations, seeders; HeidiSQL hoặc DBeaver quản trị database.
- PrimeVue 4, Tailwind CSS, Lucide Vue; Pinia khi cần trạng thái dùng chung.
- Modular monolith, một ứng dụng Laravel phục vụ Vue; session authentication và CSRF cùng origin. API riêng chỉ khi có nhu cầu tích hợp.
- Database duy nhất: MySQL `eventmanager`; UTF8MB4; lưu thời điểm UTC, hiển thị Asia/Ho_Chi_Minh.
- Môi trường local: Laragon trên Windows, thư mục đề xuất `C:\laragon\www\EventManager`; domain dự kiến http://eventmanager.test với virtual host trỏ vào public/. Vite phục vụ tài nguyên phát triển. MySQL host 127.0.0.1, port 3306, user root và mật khẩu trống chỉ là cấu hình local mặc định dự kiến, cần xác minh thực tế.

## 3. Phạm vi và người dùng
Một công ty duy nhất, không có tenant hoặc organization_id. Nhân viên có tài khoản đăng nhập, gồm chính thức, thời vụ, cộng tác viên. Một tài khoản có thể có nhiều vai trò; hỗ trợ vai trò tùy chỉnh.

| Vai trò mặc định | Trách nhiệm nghiệp vụ |
|---|---|
| ADMIN | Giám đốc/quản trị hệ thống |
| MANAGER | Quản lý và điều phối sự kiện |
| EMPLOYEE | Thực hiện công việc được phân công |
| HR | Quản lý nhân sự |
| ACCOUNTANT | Theo dõi nghiệp vụ kế toán |

Quyền thực tế được cấp tường minh, không mặc định suy ra từ tên vai trò. Phạm vi dữ liệu dự kiến NONE (quyền không gắn đối tượng), SELF, ASSIGNED, MANAGED, ALL; hợp các phạm vi được cấp theo từng quyền, không coi chúng là thứ bậc. Nhân viên chỉ xem sự kiện được phân công nếu có quyền; quản lý xem toàn bộ khi được cấp quyền và scope phù hợp.

## 4. Các module nghiệp vụ
### 4.1 Tài khoản và phân quyền
Đăng nhập bằng username hoặc email, không tự đăng ký; quản lý trạng thái tài khoản, nhiều role, permission, phiên đăng nhập, đổi mật khẩu, mật khẩu tạm và khôi phục mật khẩu. Tài khoản ADMIN local được khởi tạo bằng AdminSeeder: username `admin`, email `admin@gmail.com`, mật khẩu `123456` được hash bằng Laravel, trạng thái ACTIVE và vai trò ADMIN. Seeder không tạo trùng hoặc ghi đè mật khẩu hiện có; chỉ dùng trong môi trường local, không dùng thông tin đăng nhập này cho production. Vô hiệu hóa thay vì xóa tài khoản có lịch sử. Audit các thao tác quan trọng, không lưu mật khẩu/token. Cơ chế JWT/refresh của dự án cũ không phải yêu cầu của EventManager; EventManager dự kiến dùng session Laravel. Email provider chưa xác định.

### 4.2 Nhân sự và khách hàng
Hồ sơ nhân viên, phòng ban, chức vụ, loại nhân sự, trạng thái làm việc, liên kết tài khoản. Quản lý khách hàng và thông tin liên hệ phục vụ sự kiện.

### 4.3 Sự kiện và điều phối
Quản lý sự kiện, khách hàng, một hoặc nhiều địa điểm, lịch trình, nhiều quản lý, phân công nhân viên, công việc và lịch sử trạng thái. Tạo sự kiện theo quyền. Nhân viên có thể tham gia các sự kiện trùng thời gian; cảnh báo không chặn. Theo dõi tiến độ trước, trong và sau sự kiện.

### 4.4 Chấm công
Ghi nhận thời gian làm việc linh hoạt, hỗ trợ ca qua nửa đêm và nhiều ca. Quy tắc xác định ngày công, OT, nghỉ, duyệt công và tính lương chưa chốt cho dự án này; không mặc định áp dụng chính sách từ dự án khác.

### 4.5 Thiết bị và kho
Danh mục thiết bị, thiết bị theo số lượng hoặc serial, nhiều kho, tồn kho, chứng từ và lịch sử biến động. Quản lý yêu cầu thiết bị cho sự kiện, bàn giao, thu hồi từng phần, kiểm tra trước/trong/sau show, hư hỏng, mất mát, tiêu hao, nhà cung cấp và thuê thiết bị. Quy tắc ghi sổ kho, duyệt chứng từ và xử lý sự cố cần đặc tả trước triển khai.

### 4.6 Báo cáo
Tổng quan sự kiện, nhân sự, chấm công, thiết bị và kho theo quyền. Chỉ hiển thị số liệu thực; chỉ số chi tiết và xuất báo cáo sẽ xác định theo từng module.

## 5. Mô hình dữ liệu logic dự kiến
Đây là danh mục thực thể nghiệp vụ, chưa phải schema vật lý hoặc migration đã duyệt.

| Nhóm | Thực thể |
|---|---|
| Nền tảng | users, roles, permissions, user_roles, role_permissions, sessions, password_reset_tokens, company_settings, audit_logs |
| Nhân sự | departments, positions, employees |
| Sự kiện | customers, venues, events, event_locations, event_schedules, event_managers, event_assignments, event_tasks, event_status_history |
| Kho | equipment_categories, equipment_items, equipment_assets, warehouses, stock_balances, stock_documents, stock_document_items, stock_movements |
| Thiết bị sự kiện | event_equipment_requests, event_equipment_request_items, equipment_handovers, equipment_handover_items, equipment_inspections, equipment_inspection_items, equipment_incidents |
| Thuê ngoài | suppliers, equipment_rentals, equipment_rental_items |
| Chấm công | Chưa chốt thực thể |

Quan hệ chính: user–role và role–permission nhiều-nhiều; employee liên kết user; event liên kết customer, nhiều địa điểm, quản lý và nhân viên; warehouse và equipment liên kết tồn kho; chứng từ có nhiều dòng; bàn giao/kiểm tra liên kết sự kiện và thiết bị. UUID cho thực thể nghiệp vụ là định hướng kế thừa thiết kế cũ, khóa ghép cho bảng liên kết khi phù hợp. Schema Laravel sessions/reset và các bảng hạ tầng có thể khác dự án cũ. Ràng buộc FK, unique, index và transaction được xác định trong thiết kế vật lý MySQL.

## 6. Kiến trúc mã nguồn dự kiến
```text
app/
  Models/
  Http/Controllers/
  Http/Requests/
  Policies/
  Services/
  Actions/
  Enums/
database/
  migrations/
  seeders/
  factories/
resources/js/
  layouts/          # AdminLayout, AuthLayout, BlankLayout
  components/
    layout/         # Header, Sidebar, Breadcrumb, UserMenu, MobileNav
    ui/             # Thành phần UI chuẩn hóa
    data/           # DataTable, Search, Filter, Pagination
    feedback/       # Skeleton, EmptyState, ErrorState, ConfirmDialog
    common/         # PageHeader, PageContainer, SectionCard, PermissionGate
  pages/            # Inertia pages theo module
  features/         # Component và logic riêng từng nghiệp vụ
  composables/
  stores/
  config/
  types/
  utils/
resources/css/      # Design tokens, theme, transitions
routes/
tests/Feature/
tests/Unit/
```
Cấu trúc này mô tả định hướng; thư mục chỉ cần xuất hiện khi có chức năng tương ứng. Controller điều phối request, Form Request xác thực dữ liệu, Policy kiểm tra quyền và scope, Service/Action xử lý nghiệp vụ, Model quản lý dữ liệu. Component chung nhận props/emits/slots có kiểu rõ ràng, không chứa logic API nghiệp vụ; ưu tiên PrimeVue trực tiếp nếu không cần wrapper.

## 7. UI/UX
Giao diện tiếng Việt, quản trị doanh nghiệp hiện đại, responsive desktop/tablet/mobile. Design tokens tập trung cho màu, font, spacing, radius, shadow và animation. Bảng màu đề xuất: primary #2563EB, sidebar #172B4D, background #F1F5F9, surface #FFFFFF, text #1E293B; font Inter hoặc tương đương hỗ trợ tiếng Việt.

AdminLayout gồm sidebar thu gọn, header, breadcrumb, user menu, vùng nội dung; mobile dùng drawer. AuthLayout dùng cho đăng nhập và khôi phục mật khẩu; BlankLayout cho trang lỗi. Menu tập trung theo permission. Trang chuyển mượt, sidebar 200–250ms, transition nhẹ 150–200ms, hỗ trợ reduced motion. Skeleton, empty/error/retry, toast, validation theo trường, chống submit trùng, debounce tìm kiếm khoảng 300ms, hủy request cũ, focus bàn phím và không tràn ngang. Bảng dữ liệu ưu tiên lọc/phân trang/sắp xếp phía server khi phù hợp. Không hiển thị dữ liệu giả.

## 8. Bảo mật và chất lượng
Session cookie HttpOnly, Secure khi HTTPS, CSRF, rate limit, hash mật khẩu an toàn, thu hồi phiên khi cần, kiểm tra quyền ở backend kể cả khi UI ẩn thao tác. Audit có kiểm soát truy cập và không chứa bí mật. Chỉ sử dụng MySQL qua Laragon với duy nhất database `eventmanager`. Không sử dụng database kiểm thử riêng hoặc SQLite, kể cả SQLite trong bộ nhớ. Cấu hình PHPUnit nếu được sử dụng phải phù hợp với MySQL và không ghi đè kết nối sang SQLite. Giai đoạn đầu chỉ kiểm tra cơ bản kết nối, migration, seeder và hoạt động ứng dụng; chưa yêu cầu bộ kiểm thử tự động phức tạp. Vì chỉ có một database, không chạy RefreshDatabase, DatabaseMigrations, DatabaseTruncation hoặc kiểm thử có khả năng xóa hay thay đổi dữ liệu ngoài phạm vi được phép. Chính sách lưu audit, mật khẩu và giới hạn đăng nhập chi tiết cần xác nhận trong EventManager.

## 9. Lộ trình dự kiến
1. Nghiên cứu nghiệp vụ, thiết kế schema MySQL, tạo migration, Eloquent Model và seeder ADMIN; kiểm tra cấu hình Laravel/Vue/MySQL cần thiết.
2. Hoàn thiện nền tảng nếu còn thiếu.
3. Authentication, RBAC và audit.
4. Layout, design system và UI quản trị tài khoản.
5. Nhân sự, khách hàng.
6. Sự kiện, điều phối.
7. Chấm công sau khi chốt chính sách.
8. Danh mục thiết bị, kho, serial.
9. Nghiệp vụ kho, bàn giao, kiểm tra, thuê thiết bị.
10. Báo cáo, bảo mật, kiểm thử và triển khai.

## 10. Trạng thái
EventManager là dự án mới, chưa xác nhận cài đặt framework, kết nối MySQL, migration hay triển khai chức năng. Dự án NestJS cũ chỉ là nguồn tham khảo nghiệp vụ. Các lựa chọn Inertia, session, tên database, màu sắc và cấu trúc trên là đề xuất kiến trúc; phiên bản công nghệ, thông tin công ty, chính sách chấm công/kho và nhu cầu chuyển dữ liệu cũ chưa được xác nhận.
