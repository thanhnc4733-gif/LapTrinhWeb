# KNW-AI-01 - Tìm kiếm tri thức ngữ nghĩa (Tuần 1)

Người làm: Lê Quốc Vinh (`LeVinh`) - nhánh `feature/knowledge-ai-search`.

Tuần 1 mình mới làm phần khảo sát G0 và viết trước bản BM25 đơn giản + lọc quyền/phiên bản để làm mốc so sánh (Baseline 1). Hiện **chưa có dữ liệu thật** và **chưa train model AI**.

Các file hiện có:
- `experiment_protocol.md`: bản nháp kế hoạch thử nghiệm, khảo sát dữ liệu, cấu hình máy và câu hỏi G0.
- `bm25_baseline.py`: bỏ dấu tiếng Việt, lọc bài theo quyền/trạng thái/phiên bản trước khi tìm, tính điểm BM25 cơ bản, báo `abstained` khi không khớp và `expired` khi quyền/phiên bản đổi.
- `test_bm25_baseline.py`: các test nhỏ chạy thử bằng `unittest` (chạy offline, không cần cài thư viện ngoài).

Cách chạy test:

```bash
python -m unittest discover -s Modules/Knowledge/ai/semantic_search -p "test_*.py" -v
```
