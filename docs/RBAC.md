# RBAC và Data Scope

EventManager lưu Role, Permission và `permission_role.scope` trong MySQL. Quyền hiệu lực của tài khoản là hợp nhất các scope từ các Role; không có thứ bậc tự động giữa SELF, ASSIGNED, MANAGED và ALL.

## Permission Registry

`App\Support\PermissionRegistry` là nguồn metadata backend duy nhất. API quản lý permission trả về key, tên, mô tả, module, supported scopes, giải thích scope và risk level để giao diện không tự duy trì danh sách scope. Khi thêm permission, phải bổ sung quy tắc registry và PermissionSeeder; permission chưa có supported scope không được cấp mới.

Các module hiện có được nhóm theo dữ liệu thực tế: Tài khoản, Vai trò & phân quyền, Nhân sự, Khách hàng, Sự kiện, Phân công & công việc, Chấm công, Duyệt công & điều chỉnh và Tiền công & thu nhập.

## Scope

- `NONE`: không gắn đối tượng; hiện không tự động xuất hiện nếu permission không hỗ trợ.
- `SELF`: dữ liệu của nhân viên gắn với tài khoản hiện tại.
- `ASSIGNED`: đối tượng có quan hệ phân công hợp lệ.
- `MANAGED`: đối tượng thuộc phạm vi quản lý hợp lệ.
- `ALL`: toàn bộ phạm vi công ty cho permission đó, không phải toàn quyền hệ thống.

Frontend chỉ hiển thị `supported_scopes`; backend kiểm tra lại registry, quyền của người thao tác và ràng buộc nghiệp vụ trong transaction. Scope không hợp lệ bị từ chối kể cả khi gọi API trực tiếp.

## Quản lý thay đổi

Dialog phân quyền giữ bản gốc và bản chỉnh sửa trong bộ nhớ, hỗ trợ tìm kiếm không dấu, lọc module, cảnh báo quyền nhạy cảm, đếm permission/scope, khôi phục và cảnh báo đóng khi chưa lưu. Lưu quyền gửi `role_updated_at`; nếu Role đã thay đổi bởi người khác, backend từ chối để tránh ghi đè âm thầm. Audit ghi trạng thái grants trước và sau.

Scope cũ không hợp lệ chỉ được cảnh báo trong danh sách Role, không bị xóa hàng loạt và không được dùng để cấp quyền mới. Role ADMIN và Role của chính người thao tác vẫn được bảo vệ theo service hiện tại.
