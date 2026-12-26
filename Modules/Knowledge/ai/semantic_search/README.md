# KNW-AI-01 — Tìm kiếm tri thức ngữ nghĩa (Tuần 1 / G0)

- **Phụ trách:** Lê Quốc Vinh (`LeVinh` — MSSV `087207003988`)
- **Nhánh Git:** `feature/knowledge-ai-search`
- **Truy vết yêu cầu:** `KNW-FR-06`, `KNW-MF-06`, `KNW-AC-06`, `KNW-AI-01-RQ-01..10`
- **Trạng thái:** Bản thiết kế và nền tảng Baseline 1 Tuần 1 (cổng **G0** dự thảo). **Chưa có dataset thật, chưa train/fine-tune model AI và chưa nghiệm thu.**

## Các file trong thư mục Tuần 1

| File | Mục đích |
| --- | --- |
| `experiment_protocol.md` | Khảo sát nguồn dữ liệu, phần cứng thực tế (RTX 3050 6 GB / Core 5 210H / RAM 23,64 GB), thiết kế 2 baseline, model fine-tune, 2 ablation, ngưỡng G0 và câu hỏi mở gửi giảng viên. |
| `bm25_baseline.py` | Tầng tiền xử lý tiếng Việt có dấu/không dấu, bộ lọc quyền ACL & phiên bản hiện hành trước retrieval, **Baseline 1 (Okapi BM25)** thuần Python, cơ chế `abstain` khi thiếu nguồn và kiểm tra lại quyền/version sau retrieval (`expired`). |
| `test_bm25_baseline.py` | Bộ kiểm thử `unittest` xác minh chuẩn hóa không dấu, lọc ACL trước retrieval, loại bài draft/archived, xử lý 2 phiên bản mâu thuẫn, hỏi nhiều ý, tổ hợp nhiều ca khó cùng lúc, `abstained` và `expired` khi quyền/phiên bản đổi. |
| `.gitignore` | Chặn commit `__pycache__/`, `output/`, `checkpoints/`, `datasets/` và các file trọng số model lớn (`*.bin`, `*.safetensors`, `*.pt`, `*.ckpt`). |

## Cách chạy kiểm thử Tuần 1 (không cần cài thêm thư viện, chạy offline)

```bash
python -m unittest discover -s Modules/Knowledge/ai/semantic_search -p "test_*.py" -v
```

## Checklist Tuần 1 (G0) của `LeVinh`

- [x] Đọc các tài liệu bắt buộc (`REQUIREMENTS.md`, `CUSTOMIZATION_GUIDE.md`, `AI_REQUIREMENTS_STANDARD.md`, `Examples/README.md`, `Examples/ai_contract.json`).
- [x] Khảo sát phần cứng thực tế và ghi nhận trung thực công cụ đã cài / chưa cài.
- [x] Khảo sát tính khả thi dữ liệu theo `DATA-01..04` và liệt kê câu hỏi mở G0 cần giảng viên xác nhận.
- [x] Hoàn thiện bản thảo `experiment_protocol.md` (2 baseline, phương án fine-tune, 2 ablation, 5 ca khó, ngưỡng G0).
- [x] Xây dựng và chạy PASS unit test cho tầng pre-filter ACL/version + Baseline 1 (BM25) thuần Python.
- [x] Cập nhật khai báo `KNW-AI-01` vào `Modules/Knowledge/CUSTOMIZATION.md`.
- [ ] Review chéo với Tuâns, Tranan và Thành (Leader); xác nhận G0 với giảng viên trước khi sang Tuần 2 (labeling guide, dataset manifest và hợp đồng `AIRun`).
