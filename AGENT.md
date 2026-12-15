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
Ghi nhận thời gian làm việc thực tế linh hoạt, nhiều khoảng và qua ngày; tính tiền theo giờ và khung giờ cấu hình. Không suy ra chấm công hay tiền công từ thời gian phân công dự kiến. Chính sách đã thống nhất và các điểm cần HR xác nhận được ghi tại [docs/ATTENDANCE.md](docs/ATTENDANCE.md); TASK 07.1 đang triển khai, chưa nghiệm thu.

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
 Design System tập trung quản lý màu, typography, khoảng cách, bo góc, shadow, lớp phủ và chuyển động. Sử dụng Component-Based Architecture kết hợp tổ chức theo tính năng; tùy chỉnh PrimeVue phù hợp hệ thống.

Màu sáng: primary #1E40AF, nền và sidebar #F1F5F9, bề mặt #FFFFFF, heading #0F172A, chữ #334155, muted #64748B, viền #E2E8F0, banner #E5F3FD. Màu tối: primary #38BDF8, nền và sidebar #020617, bề mặt #0F172A, heading #F1F5F9, chữ #CBD5E1, muted #94A3B8, viền #1E293B, banner #0F172A. Token trạng thái, card xanh/tím và màu nhấn được khai báo tại resources/css/app.css; preset PrimeVue tại resources/js/app.ts dùng chung selector .dark. Mặc định giao diện sáng nếu chưa lưu lựa chọn; hỗ trợ sáng, tối và theo hệ thống. Typography dùng Instrument Sans và font dự phòng hỗ trợ tiếng Việt; component dùng PrimeVue 4 và các component hiện có.

AdminLayout có GlobalHeader toàn chiều ngang; sidebar thu gọn và MainContent nằm bên dưới, mobile dùng drawer. AuthLayout dùng cho đăng nhập và khôi phục mật khẩu; BlankLayout cho trang lỗi. Menu tập trung theo permission. Responsive Design cho mobile, tablet và desktop; transition thông thường 150ms, sidebar khoảng 250ms, hỗ trợ reduced motion. Skeleton, empty/error/retry, toast, validation theo trường, chống submit trùng, debounce tìm kiếm khoảng 300ms, hủy request cũ, focus bàn phím và không tràn ngang. Bảng dữ liệu ưu tiên lọc/phân trang/sắp xếp phía server khi phù hợp. Không hiển thị dữ liệu giả.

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
Laravel, Inertia, xác thực phiên và MySQL eventmanager đã được cài đặt. Các migration nền tảng và phần mở rộng nhân sự, khách hàng đã chạy. TASK 04 ở trạng thái REVIEW, chưa được người dùng nghiệm thu: đã triển khai API, phân quyền, audit, các trang nhân viên, chi tiết phòng ban/chức vụ và danh sách, tạo, sửa, hồ sơ khách hàng cùng người liên hệ. Phạm vi xem nhân viên hỗ trợ ALL, SELF và MANAGED (nhân viên báo cáo trực tiếp); ASSIGNED chưa được xác định và bị từ chối, các thao tác ghi yêu cầu phạm vi ALL.

Đã kiểm tra build, kiểu TypeScript, lint, Pint, cú pháp PHP, route và trạng thái migration; đã đăng nhập và xem danh sách, form và hồ sơ khách hàng, tab người liên hệ, chi tiết chức vụ, dialog chỉnh sửa và validation trên trình duyệt. Dữ liệu nhân viên và phòng ban đang trống nên chưa kiểm tra đầu-cuối các trang chi tiết tương ứng; chưa kiểm tra thao tác ghi thành công, phân trang nhiều trang hoặc các tổ hợp scope thực tế. Không tạo dữ liệu giả hay thay đổi ADMIN để kiểm tra. TASK 02 và TASK 03 chưa được nghiệm thu toàn bộ. Dự án NestJS cũ chỉ là nguồn tham khảo nghiệp vụ. Thông tin công ty, chính sách chấm công/kho và nhu cầu chuyển dữ liệu cũ chưa được xác nhận.

TASK 05 ở trạng thái DONE theo xác nhận của người dùng. Đã triển khai danh mục địa điểm; danh sách, tạo, sửa và hồ sơ sự kiện; trạng thái, người phụ trách, địa điểm, lịch trình và timeline; lịch tháng/tuần/ngày; cảnh báo xung đột và audit. Phạm vi sự kiện ALL, MANAGED và ASSIGNED được áp dụng ở backend, các phạm vi khác bị từ chối. Migration và 13 permission được bổ sung trong lượt trước; lượt tiếp tục không thay đổi schema hoặc chạy lại seeder.

Đã kiểm tra định dạng, cú pháp, route, migration, TypeScript, lint và build; duyệt trình duyệt các màn hình danh sách, form tạo và lịch với dữ liệu hiện tại, desktop và mobile. Đã kiểm tra tạo sự kiện, lịch trình qua ngày, lịch sử trạng thái, audit, một số phạm vi và xung đột bằng transaction rollback; không lưu dữ liệu kiểm tra. Do chưa có sự kiện thực tế, chưa kiểm tra đầu-cuối trên trình duyệt các trang chi tiết, timeline có dữ liệu, chỉnh sửa, hủy, quản lý liên kết và các tổ hợp quyền người dùng thực tế. Không tự động hoàn thành sự kiện theo thời gian; quy tắc chuyển trạng thái chi tiết vẫn cần nghiệp vụ xác nhận.

TASK 06 đang triển khai, chưa đủ cơ sở kết luận hoàn thành hoặc chuyển REVIEW. Đã bổ sung phân công nhân sự theo sự kiện/lịch trình và hàng loạt, cảnh báo xung đột tại backend, quản lý công việc và trạng thái, Kanban, công việc và lịch dự kiến cá nhân, tích hợp hồ sơ sự kiện/nhân viên, phân quyền theo phạm vi và audit. Phân công cấp sự kiện và phân công lịch trình được phân biệt; khi phân công chỉ theo lịch trình bị hủy toàn bộ, quyền xem sự kiện theo ASSIGNED không còn hiệu lực. Không tự động tạo chấm công hoặc tính tiền từ phân công.

Đã kiểm tra migration, cú pháp PHP, Pint, route, TypeScript, lint, build và các màn hình chính trên trình duyệt. Kiểm tra transaction rollback bao gồm phân công nhiều lịch trình không tạo trùng phân công sự kiện, xung đột/liền kề, batch thất bại không ghi một phần, trạng thái công việc, audit và thu hồi phạm vi ASSIGNED. Chưa kiểm tra đầu-cuối toàn bộ luồng ghi, thay đổi trạng thái cá nhân, Kanban có dữ liệu hoặc mọi tổ hợp role và scope trên tài khoản thực. Chính sách TASK 07 đã được ghi ở [docs/ATTENDANCE.md](docs/ATTENDANCE.md); chưa triển khai chấm công hoặc tính lương.

Rà soát tiếp đã sửa việc bỏ sót xung đột của phân công cấp sự kiện khi có lịch trình con, thiếu phân công này trong lịch cá nhân, địa điểm không được cập nhật khi phân công lại, và khả năng xóa phòng ban công việc khi thiếu quyền. Đã bổ sung ghi và trình bày audit trước/sau bằng tiếng Việt, phân trang và giới hạn dữ liệu theo quyền; các audit cũ chỉ hiển thị thông tin đã từng được ghi. Kiểm tra rollback đã xác minh các khoảng trùng, liền kề, qua ngày, phân công đã hủy, sự kiện có lịch trình con, cập nhật địa điểm khi phân công lại, từ chối thay đổi phòng ban/người thực hiện khi thiếu quyền, một số luồng ghi và audit, cùng truy vấn scope ALL, MANAGED, ASSIGNED, SELF, NONE. Các transaction kiểm tra đã rollback.

Đã kiểm tra rollback API lịch cá nhân với phân công qua ngày, công việc thuộc nhân viên khác và phân công đã hủy; kiểm tra che trường audit khi thiếu quyền và batch thất bại không để lại phân công hoặc audit một phần. Chưa xác minh Kanban có dữ liệu, lịch cá nhân và toàn bộ luồng ghi bằng trình duyệt; chưa xác minh toàn bộ tổ hợp permission, data scope và IDOR qua HTTP hoặc tất cả trường hợp địa điểm bằng hồi quy trong lượt hoàn thiện. Không có kết luận REVIEW cho đến khi các điều kiện còn lại được đáp ứng. Tại thời điểm kiểm tra này, TASK 07 chưa được triển khai.

TASK 07.1 ở trạng thái REVIEW, chưa được người dùng nghiệm thu. Đã triển khai khoảng làm việc và nhật ký gốc, bắt đầu/kết thúc, lịch sử và thống kê, khai báo và quản lý yêu cầu bổ sung, danh mục loại công việc, quản lý chấm công, cấu hình GPS/QR và tích hợp hồ sơ nhân viên/sự kiện. Thống kê phân biệt thời gian đang mở, đã ghi nhận, đang chờ và đã duyệt; yêu cầu chưa duyệt không thay đổi bản ghi gốc. Không triển khai duyệt công hoặc tính tiền.

Đã kiểm tra transaction rollback các luồng cơ bản, phân bổ qua ngày/tháng, thống kê và quyền theo scope, so sánh yêu cầu với bản gốc, kiểm tra trùng khoảng khác, QR hết hạn/thu hồi/sai sự kiện và liên kết công việc cá nhân. Đã kiểm tra một số endpoint qua HTTP và giao diện quản lý mobile bằng response mô phỏng; đó không phải kiểm tra E2E. Chưa xác minh đồng thời bằng hai kết nối, camera/GPS trên thiết bị thực, toàn bộ tổ hợp quyền hoặc toàn bộ luồng ghi trên trình duyệt. Quy trình duyệt và xử lý điều chỉnh vẫn thuộc TASK 07.2.

TASK 07.2 ở trạng thái REVIEW, chưa được người dùng nghiệm thu. Đã bổ sung migration lịch sử phê duyệt và các trường người xác nhận, người phê duyệt, phiên bản, snapshot trước/sau và lý do trên dữ liệu chấm công/yêu cầu điều chỉnh. Backend dùng `AttendanceApprovalService` với transaction và khóa bản ghi, bắt buộc luồng quản lý rồi HR, ngăn tự duyệt, ngăn phê duyệt khoảng mở/trùng và hỗ trợ xử lý hàng loạt. Các endpoint xác nhận, phê duyệt, trả về quản lý, yêu cầu bổ sung, từ chối và lịch sử được bảo vệ bởi RBAC/Data Scope; PermissionSeeder idempotent đã bổ sung các quyền 07.2 cho ADMIN hiện có. Giao diện quản lý chấm công có thao tác theo trạng thái và thông báo lỗi.

TASK 07.2 chưa triển khai Payroll/OT/đơn giá/kỳ công; chưa có kết luận DONE. Chưa xác minh camera/GPS thực, đồng thời hai kết nối hoặc toàn bộ tổ hợp quyền trên trình duyệt; kiểm tra response mô phỏng được ghi rõ là không phải E2E.

TASK 07.3 ở trạng thái REVIEW, chưa được người dùng nghiệm thu. Đã bổ sung nền tảng cấu hình Hourly Payroll gồm đơn giá nhân viên theo khoảng hiệu lực, chính sách và phiên bản, khung giờ FIXED_RATE/BASE_MULTIPLIER, gán phạm vi, lịch ngày, OT/làm đêm, Bonus và phụ cấp. Giá trị tiền dùng Decimal; kiểm tra chồng lấn đơn giá và kiểm tra tối thiểu khi phát hành phiên bản được thực hiện ở backend. Giao diện cấu hình tiền công có danh sách, form đơn giá/chính sách và công cụ mô phỏng; mô phỏng không tạo payroll, không thay đổi chấm công và không thanh toán.

Permission tiền công được tách khỏi quyền nhân sự và quyền chấm công; ADMIN được seed idempotent, không cấp tự động cho role khác. Chưa xác định chính sách pháp lý, ngưỡng OT, ngày lễ thực tế, bonus/phụ cấp hoặc mức tiền của công ty; không seed dữ liệu nghiệp vụ. TASK 07.4 chưa triển khai.
TASK 07.4 — trạng thái REVIEW. Đã triển khai Payroll Calculation Engine chỉ đọc attendance APPROVED, kiểm tra trùng/khoảng hợp lệ, phân đoạn theo Asia/Ho_Chi_Minh, ngày, khung giờ, đơn giá lịch sử và phiên bản chính sách; tính tiền dùng BCMath. Snapshot và các phân đoạn được lưu trong payroll_calculations/payroll_calculation_items; tính lại tạo kết quả mới và đánh dấu kết quả cũ STALE; batch xử lý độc lập từng nhân viên.

OT, ngày lễ, Bonus và phụ cấp chưa có căn cứ xác nhận được ghi cảnh báo/PROVISIONAL, không mặc định thành 0 đồng và không phải bảng lương chính thức. Đã bổ sung RBAC payroll-calculations.*, Audit Log và màn hình payroll/Calculations. Chưa triển khai TASK 07.5/07.6, chốt kỳ hoặc thanh toán.

TASK 07.5 — trạng thái REVIEW. Đã bổ sung bảng công cá nhân, thu nhập cá nhân và quản lý bảng công dựa trên attendance/payroll hiện có, không tạo bảng trùng. Tổng hợp tháng chỉ chọn một payroll calculation hiện tại bao phủ toàn kỳ, loại bỏ kết quả lỗi thời/thất bại để chống cộng trùng; thiếu kết quả hiển thị chưa tính. Chi tiết đọc snapshot và phân đoạn nguồn, phân biệt PROVISIONAL với kết quả hoàn chỉnh. Permission `timesheets.*`, `earnings.*` và `event-labor-costs.view` đã được bổ sung idempotent cho ADMIN; dữ liệu cá nhân xác định Employee từ tài khoản. Chưa triển khai chốt kỳ, thanh toán, xuất Excel hoặc quy tắc phân bổ bonus/phụ cấp theo sự kiện; chưa chuyển DONE.

FINALIZE TASK 07.5 đã bổ sung tab bảng công/thu nhập có kiểm soát quyền trong hồ sơ nhân viên, tab chi phí nhân sự trong hồ sơ sự kiện, widget dashboard theo quyền và khu vực dữ liệu cần xử lý. Các truy vấn tiếp tục dùng attendance/payroll hiện tại, chọn kết quả bao phủ kỳ và không cộng kết quả lỗi thời. TASK 07.5 vẫn ở REVIEW; chưa triển khai chốt kỳ, thanh toán hoặc TASK 07.6.

TASK RBAC — trạng thái REVIEW. Đã chuẩn hóa metadata Permission và supported scopes qua `App\\Support\\PermissionRegistry`; API permission trả metadata backend làm nguồn cho giao diện. Màn hình Vai trò & quyền hỗ trợ tìm kiếm không dấu, lọc module, chỉ hiển thị scope hợp lệ, cảnh báo quyền nhạy cảm/scope cũ, đếm quyền, khôi phục thay đổi và cảnh báo đóng khi chưa lưu. Backend kiểm tra scope theo Registry, thẩm quyền người thao tác, khóa Role trong transaction và kiểm soát `role_updated_at` để chống ghi đè đồng thời; Audit ghi grants trước/sau. Không thay đổi schema hoặc quyền ADMIN hiện có.

TASK 07.6 — trạng thái REVIEW. Đã bổ sung quản lý kỳ công theo tháng với `OPEN/REVIEWING/APPROVED/LOCKED`, đối soát dữ liệu attendance/payroll, tính tiền toàn kỳ qua PayrollCalculationService, xác nhận, khóa và snapshot bất biến. Bổ sung điều chỉnh sau chốt tham chiếu, thanh toán thủ công nhiều lần và xuất `.xlsx` giới hạn quyền. Các nghiệp vụ chốt đều kiểm tra lại ở Backend/Transaction; không triển khai chuyển khoản, thuế, bảo hiểm hoặc thanh toán tự động. Kỳ có khoản OT/Bonus/phụ cấp chưa xác định vẫn bị chặn khóa.

TASK 08.1 — trạng thái REVIEW. Đã tái sử dụng `equipment_categories` và `equipment_items` của TASK 01, mở rộng catalog bằng migration `2026_12_15_070000_extend_equipment_catalog`; bổ sung Unit of Measure, Technical Specifications và Virtual Kit. Backend có CRUD danh mục cây, đơn vị, Equipment Type, specs, ảnh nhận diện và Kit components, sinh mã CAT/UOM/EQ/KIT an toàn, validation SERIAL/QUANTITY và Audit before/after. Permission catalog đăng ký qua PermissionRegistry với Scope ALL vì là dữ liệu dùng chung. Chưa triển khai kho, asset serial, tồn kho, đặt trước, bàn giao, kiểm kê, bảo trì hoặc thuê; các phần này thuộc TASK 08.2 trở đi.
## TASK 08.2 – Warehouse Management (REVIEW)

- Migration: `2026_12_15_080000_extend_warehouse_management`.
- Added warehouse profile fields, hierarchical locations, and warehouse staff assignments.
- Added `WarehouseController`, warehouse/location/staff routes, Vue list and location pages, RBAC permissions and data scopes.
- No stock, asset, movement, or sample operational data is created.
- Technical checks passed: migration, PermissionSeeder, Pint, TypeScript check, Vite build, route list.
- Finalized UI actions: warehouse edit/status, location edit/parent/purpose/order/status, staff assignment and end-assignment, and warehouse activity tab.
- Next task: TASK 08.3 – Equipment Asset & QR Management.
## TASK 08.3 – Equipment Asset & QR Management (REVIEW)

- Added migration `2026_12_15_090000_extend_equipment_assets_for_qr` on existing `equipment_assets`.
- Added asset registration, bulk registration, profile update, image upload/delete, QR identifier/payload and authenticated QR lookup APIs.
- Added Equipment Asset list and QR lookup pages, sidebar permissions, PermissionRegistry and idempotent PermissionSeeder entries.
- No stock balance, stock movement, warehouse placement, or sample asset data is created.
- Finalized Asset Profile tabs, QR image/print/download, camera scanner reuse, authenticated asset/type QR lookup, and backend value-field protection.
- Equipment Type/Warehouse physical-location integration remains intentionally deferred because stock/location transactions are TASK 08.4+ scope.
- Next task: TASK 08.4 – Inventory Management.
Tiêu chuẩn giao diện cho các TASK tiếp theo được ghi tại `docs/UI_UX_GUIDELINES.md`; việc áp dụng toàn hệ thống đang IN_PROGRESS.
