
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

- FR / MF / AC: KNW-FR-06 / KNW-MF-06 / KNW-AC-06 (`KNW-AI-01-RQ-01..10`).
- Căn cứ: `Modules/Knowledge/REQUIREMENTS.md` (v2.0, mục 13.1), `AI_REQUIREMENTS_STANDARD.md`, `Modules/Knowledge/Examples/ai_contract.json`, tài liệu tham khảo OpenSearch Neural Search & Odoo 19 AI Agents.
- Phần giữ nguyên từ nguồn / cần xác nhận G0: hành vi tìm kiếm tri thức theo ngữ nghĩa có trích nguồn; nguồn dữ liệu huấn luyện, quy mô ngoại lệ (nếu thiếu dữ liệu thật), schema ACL chi tiết và hợp đồng `AIRun` dùng chung chờ xác nhận G0 với giảng viên và nhóm.
- Phạm vi triển khai Tuần 1 (nhánh `feature/knowledge-ai-search`):
  - `Modules/Knowledge/ai/semantic_search/experiment_protocol.md`: khảo sát nguồn dữ liệu, phần cứng thực tế (RTX 3050 6 GB, Core 5 210H, RAM 23,64 GB), thiết kế 2 baseline, phương án fine-tune, 2 ablation, ngưỡng G0 và câu hỏi mở.
  - `Modules/Knowledge/ai/semantic_search/bm25_baseline.py` & `test_bm25_baseline.py`: tầng chuẩn hóa tiếng Việt không dấu, bộ lọc ACL/trạng thái/phiên bản trước retrieval, Baseline 1 (BM25 thuần Python), cơ chế `abstain` và kiểm tra lại quyền/version (`expired`).
  - `Modules/Knowledge/ai/semantic_search/README.md` & `.gitignore`.
- Phần chưa triển khai: dataset thật/nhãn/split hashes (Tuần 2–3), Baseline 2 frozen dense và fine-tune dual encoder (Tuần 3–5), bảng/service `AIRun`, `SearchAIRunJob.php`, `SemanticSearchClient.php` và giao diện tìm kiếm AI (Tuần 6).
- Tác động lõi/Docker/dependency: không sửa code lõi, migration, Docker hay dependency.
- Quy định AI nội bộ: không gọi API bên thứ ba (`third_party_api_allowed: false`); không commit dữ liệu riêng hay trọng số model lớn vào Git.
- Trạng thái: dự thảo cổng G0 (Tuần 1), chờ review từ Tuâns, Tranan và Nguyễn Công Thành (Leader).
