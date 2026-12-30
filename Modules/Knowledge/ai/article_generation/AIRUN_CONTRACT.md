# Hợp đồng AIRun dùng chung (nháp, chờ LeVinh và Thành duyệt)

## Trạng thái
requested → queued → running → proposed | abstained | failed → accepted | rejected | expired

## Trường đề xuất
id, task (search | article), requester_id, request_key (chống trùng), input_snapshot, input_hash,
cutoff_at, model_version, checkpoint, status, output, sources, confidence, error,
reject_reason, created_at, finished_at

## Quy tắc
- Kiểm tra quyền khi tạo, khi chạy và trước khi trả hoặc áp dụng kết quả.
- Cùng requester_id + request_key chỉ tạo một run.
- Nguồn hoặc quyền thay đổi thì run hết hiệu lực (expired).
- Chỉ accept mới tạo bài nháp, chỉ một lần; không tự công bố.
- Model lỗi hoặc quá thời gian thì failed, không làm hỏng chức năng khác.
