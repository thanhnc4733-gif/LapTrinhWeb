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

## KNW-AI-01 - Lê Quốc Vinh (LeVinh)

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

### Bổ sung kiểm tra toàn vẹn KNW-MF-02 và KNW-MF-04 (PR #5)

- Theo KNW-AC-02, KNW-AC-04 và REQUIREMENTS.md mục 8, 11–12. Odoo 18 Knowledge là nguồn tham khảo về bài viết, không quyết định chính sách duyệt của nhóm.
- Migration 000006 chạy sau 000004 và 000005. Chỉ sửa ba bảng Knowledge. Không thêm route, permission, queue, API hoặc dependency.
- Bản nháp, bản công bố, nguồn khôi phục và phiên bản gửi duyệt phải thuộc cùng bài. Mã yêu cầu bắt buộc khác NULL, duy nhất theo người gửi. Tầng dịch vụ cần kiểm tra mã không trống, đối chiếu nội dung và trả lại kết quả cũ khi gửi lại hợp lệ.
- Nâng cấp trên bản sao local đã sao lưu, tạm ngừng ghi. Nếu thiếu hoặc trùng mã, liên kết sai hay thiếu phiên bản, đối soát dữ liệu rồi mới chạy. MySQL có thể đã áp dụng một phần DDL nếu lỗi giữa chừng. Kiểm tra schema trước khi thử lại.
- Hoàn tác riêng 000006 bằng down() sau khi kiểm tra thứ tự migration và bản sao lưu. Không xóa bản ghi hoặc tự động rollback 000004 và 000005.
- Thử trên local/testing có user bằng php Modules/Knowledge/Tests/approval_version_smoke.php. Mong đợi PASS: KNW PR5 smoke sau khi rollback dữ liệu thử. Đính kèm kết quả thực tế ở PR.
- Chưa nghiệm thu luồng duyệt. Cần G0 về người duyệt, kiểm tra quyền, chống duyệt bản cũ, khóa đồng thời, audit, khôi phục không hồi sinh quyền, và kiểm thử trên cả ba hệ quản trị.
