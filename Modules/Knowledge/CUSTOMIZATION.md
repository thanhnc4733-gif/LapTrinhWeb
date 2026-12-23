
# CUSTOMIZATION - Knowledge

## KNW-CORE-01 - Nguyễn Công Thành

- FR: KNW-FR-01
- MF: KNW-MF-01
- AC: KNW-AC-01
- Căn cứ: REQUIREMENTS.md, mục 3–6, 11–12.
- Phạm vi: nền tảng quản lý bài tri thức.
- Route thử nghiệm: GET /modules/knowledge/articles.
- Quyền: auth, access Knowledge, module.active.
- Dữ liệu dự kiến: knowledge_articles.
- Phân quyền cấp bản ghi: chưa triển khai.
- Hợp đồng phiên bản và phạm vi doanh nghiệp: chờ thống nhất.
- Giữ nguyên chức năng Examples và các module khác.
- Không thay đổi code lõi, Docker hay dependency.
- Kiểm thử: giao diện mới, route cũ, quyền truy cập.
- Trạng thái: nền tảng, chưa nghiệm thu nghiệp vụ.

## Các nội dung cần thống nhất trước migration

- Cấu trúc bài tri thức và phiên bản.
- Quyền tác giả, người đọc, người duyệt.
- Quan hệ với danh mục và nguồn tham chiếu.
- Phương án migration và rollback.

## Kết quả phát triển nền tảng tuần 1

- Đã khởi tạo bảng knowledge_articles.
- Migration đã thực hiện thành công trên MySQL local.
- Đã xây dựng Model Article và ArticleController.
- Đã kết nối Route, Controller, Model và Blade View.
- Controller truy vấn bản nháp của tài khoản hiện tại.
- Smoke test Model và Controller: PASS.
- Dữ liệu kiểm thử đã được rollback.
- Chưa triển khai quyền bản ghi đầy đủ.
- Chưa triển khai nội dung, phiên bản và phê duyệt bài viết.