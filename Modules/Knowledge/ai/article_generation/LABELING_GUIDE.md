# Hướng dẫn gán nhãn hồ sơ - bài viết (KNW-AI-02, nháp tuần 2)

Mỗi dòng .jsonl là một hồ sơ đã đóng và được xác nhận.

| Trường | Ý nghĩa |
| --- | --- |
| case_id, thread_id | Mã hồ sơ; mã luồng gốc (dùng để chia tập) |
| status | closed_confirmed |
| private_values | Tên, địa chỉ... cần che; bị xóa sau khi che |
| notes | id, kind, text |
| answerable | Có cách xử lý đã xác nhận hay không |
| article | problem, condition, steps (text, source_id, quote), limits |

Loại ghi chú: problem, condition, tried_failed, solution, limit.

Quy tắc:
1. Mỗi bước phải dẫn tới ghi chú solution và trích nguyên văn (quote) từ ghi chú đó.
2. Không có solution thì answerable = false, không ghi bước.
3. Không thêm điều hồ sơ không nói; chưa rõ nguyên nhân thì ghi là chưa rõ.
4. Ghi tên, địa chỉ vào private_values; đọc lại sau khi che.
5. Ít nhất 20% mẫu test có hai người gán độc lập, ghi lại chỗ bất đồng.

samples/ là dữ liệu giả để chạy thử, không dùng để báo cáo kết quả.
