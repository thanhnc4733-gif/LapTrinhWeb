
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

## KNW-AI-01 - Lê Quốc Vinh (vinhle)

- FR / MF / AC: KNW-FR-06 / KNW-MF-06 / KNW-AC-06.
- Căn cứ: REQUIREMENTS.md (mục 13.1), AI_REQUIREMENTS_STANDARD.md, ai_contract.json.
- Phạm vi tuần 1 (nhánh `feature/knowledge-ai-search`):
  - `ai/semantic_search/experiment_protocol.md`: bản nháp kế hoạch thử nghiệm, khảo sát dữ liệu, cấu hình máy và câu hỏi G0.
  - `ai/semantic_search/bm25_baseline.py` & `test_bm25_baseline.py`: bản BM25 đơn giản + lọc quyền/phiên bản chạy thử bằng `unittest`.
  - `ai/semantic_search/README.md` & `.gitignore`.
- Chưa làm: thu thập/gán nhãn dữ liệu thật, chạy frozen dense, fine-tune model và nối queue/giao diện Laravel.
- Không sửa code lõi, migration, Docker hay dependency; không gọi API bên ngoài.
- Trạng thái: nháp tuần 1 (chờ chốt G0 và review).

## KNW-APPROVAL-VERSION - Lê Quốc Trường

- FR: KNW-FR-02, KNW-FR-04
- MF: KNW-MF-02, KNW-MF-04
- AC: KNW-AC-02, KNW-AC-04
- Căn cứ: REQUIREMENTS.md, mục 3–6, 8, 11–12.
- Phạm vi: nền tảng quản lý phiên bản (revision/snapshot) và luồng phê duyệt công bố bài tri thức.
- Dữ liệu dự kiến: knowledge_article_versions, knowledge_approvals.
- Quy tắc cốt lõi cần đảm bảo: công bố đúng snapshot đã duyệt, phát hiện xung đột phiên bản (version conflict) khi sửa sau gửi duyệt hoặc sửa đồng thời, khôi phục (restore) tạo revision mới và không khôi phục quyền đã thu hồi.
- Điểm chính sách G0 còn chờ chốt: vai trò được gửi duyệt/duyệt cuối, có cho tự duyệt hoặc duyệt nhiều cấp không, chu kỳ rà soát bài công bố và quy tắc hiển thị citation khi bài bị lưu trữ.
- Giữ nguyên chức năng Examples và các module khác; không thay đổi code lõi, Docker hay dependency.
- Trạng thái: đã khởi tạo khung migration, model và quan hệ trên nhánh cá nhân; chưa chạy kiểm thử migration trên DB cục bộ và chờ review hợp đồng dữ liệu với nhóm trưởng (chưa nghiệm thu nghiệp vụ).