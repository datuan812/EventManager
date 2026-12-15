# Equipment Catalog Management

## Phạm vi TASK 08.1

TASK này quản lý danh mục dùng chung, đơn vị tính, hồ sơ loại thiết bị, thông số linh hoạt, hình ảnh nhận diện và Virtual Kit. `equipment_items` của TASK 01 được tái sử dụng làm Equipment Type; không tạo Equipment Asset, tồn kho, serial vật lý, đặt trước, bàn giao, bảo trì, thuê hoặc giao dịch kho trong TASK này.

### Quyết định nghiệp vụ đã xác nhận

1. Kết hợp quản lý Serial và số lượng; 2. nhiều kho; 3. vị trí kho phân cấp; 4. QR theo tài sản hoặc loại; 5. sở hữu và thuê; 6. tình trạng tốt/hỏng/bảo trì/mất/thanh lý; 7. không tồn kho âm; 8. đặt trước kiểm tra xung đột; 9. bàn giao/thu hồi nhiều đợt; 10. hỏng/mất lập biên bản, không tự trừ lương; 11. kiểm kê và phê duyệt chênh lệch; 12. giá mua/giá trị/chi phí sửa chữa; 13. mã tự sinh hoặc nhập; 14. tái sử dụng và tiêu hao độc lập; 15. một đơn vị tồn kho chính; 16. thủ kho lập phiếu, người có quyền phê duyệt/ghi sổ; 17. chỉ POSTED thay đổi tồn; 18. đặt trước số lượng và phân bổ serial khi bàn giao; 19. đáp ứng từng phần; 20. thời gian quay vòng theo loại/sự kiện; 21. hai bên bàn giao xác nhận; 22. kiểm tra trước khi nhập tồn; 23. xuất/nhận chuyển kho; 24. kiểm kê snapshot; 25. bảo trì định kỳ và phát sinh; 26. theo dõi giá thực tế trước phân bổ nội bộ; 27. Virtual Kit gồm nhiều thành phần.

Các quyết định trên là nền tảng cho TASK 08.2–11.3; chỉ phần catalog được kích hoạt ở TASK 08.1.

## Mô hình dữ liệu

- `equipment_categories`: cây danh mục, mã CAT, trạng thái và người thay đổi.
- `equipment_units`: mã UOM, ký hiệu, cho phép thập phân và độ chính xác.
- `equipment_items`: Equipment Type với `tracking_type` SERIAL/QUANTITY, `usage_type` REUSABLE/CONSUMABLE, category, unit, ngưỡng tồn, thời gian quay vòng, ảnh và trạng thái.
- `equipment_type_specifications`: các cặp tên/giá trị/đơn vị theo từng loại, không hardcode trường kỹ thuật.
- `equipment_kits`, `equipment_kit_components`: Virtual Kit chỉ tham chiếu Equipment Type, không tạo tồn hoặc giao dịch.

Mã tự sinh dùng prefix `CAT`, `UOM`, `EQ`, `KIT` và chuỗi ngẫu nhiên kiểm tra lại trên cả bản ghi soft-delete; mã nhập thủ công được unique ở backend và database. SERIAL bắt buộc dùng đơn vị không cho thập phân; Kit không trùng component và số lượng phải dương.

## RBAC, Audit và giới hạn

Permission catalog được đăng ký qua PermissionRegistry, chỉ hỗ trợ `ALL` vì đây là danh mục dùng chung toàn công ty; không tạo SELF/MANAGED/ASSIGNED giả tạo. API danh sách, chi tiết, ghi, đổi trạng thái và upload ảnh đều kiểm tra backend. Audit lưu before/after, không lưu binary ảnh.

TASK 08.2 sẽ tiếp tục kho/vị trí; TASK 08.3 tài sản serial; TASK 08.4 tồn kho; các TASK sau xử lý đặt trước, bàn giao, kiểm kê, bảo trì, thuê và báo cáo.
## TASK 08.2 – Warehouse Management

Warehouse Management reuses the existing `warehouses` table and adds `warehouse_locations` (parent-child ZONE/RACK/BIN) and `warehouse_staff_assignments` (MANAGER/KEEPER/STAFF). Warehouse and location codes are database-constrained; stock, assets and stock movements are deliberately unchanged. Warehouse list/detail and location/staff APIs enforce `ALL`, `MANAGED`, or `ASSIGNED` scope through active assignments. No sample warehouse, location, staff assignment, or stock data is seeded.
## TASK 08.3 – Equipment Asset & QR Management

The executed migration `2026_12_15_090000_extend_equipment_assets_for_qr` extends the existing `equipment_assets` table with asset code, manufacturer serial, ownership, condition, lifecycle, value/warranty, image, QR identifier, notes, and audit actors. Only SERIAL equipment types can create assets. Registration does not create stock balances, stock movements, warehouse placement, or inventory availability. QR payloads use an application namespace and are checked by authenticated permission before lookup.
## FINALIZE TASK 08.3

Asset Profile now exposes overview, value/warranty, and QR tabs. QR images are generated locally with the existing `qrcode` package, can be downloaded/printed with print CSS, and scanner camera support reuses the Attendance ZXing component. Asset value fields are removed from responses and audit snapshots unless `equipment-assets.view-value` is granted; updates require `equipment-assets.update-value`. Equipment Type QR uses a separate `em:v1:type:` namespace. Physical warehouse placement and inventory remain deferred to TASK 08.4.
