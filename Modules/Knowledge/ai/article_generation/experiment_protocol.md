# KNW-AI-02 (FR-07, MF-07, AC-07): Kế hoạch thử nghiệm (nháp)
Người làm: Tranan. Người review: Trường, LeVinh (chưa review).

- **Mục tiêu:** từ hồ sơ đã xử lý, AI viết nháp bài (vấn đề, điều kiện, cách xử lý, giới hạn) có trích đoạn nguồn; che thông tin riêng; thiếu cách xử lý thì cảnh báo; người duyệt đồng ý mới lưu.
- **Đầu vào:** chỉ dữ liệu có tại lúc yêu cầu. **Đáp án:** bài do người duyệt.
- **Dữ liệu:** cần 500 cặp (học/chỉnh/thi: 350/50/100), chia theo hồ sơ gốc; ≥ 20% bài thi thiếu hoặc mâu thuẫn nguồn. **Hiện chưa có dữ liệu**, chưa có hash.
- **Cần che:** tên, SĐT, email, địa chỉ, giấy tờ, tài khoản, mật khẩu, mã khách/đơn, IP.
- **Ca khó:** có thông tin riêng, cách đã thử thất bại, tài liệu hết hạn, nhiều khách chung luồng, chưa rõ nguyên nhân.
- **Model:** fine-tune Qwen2.5-1.5B-Instruct (LoRA). Learning rate 1e-4/2e-4, rank 8/16, tối đa 3 epoch, seed 42/123/2026.
- **So sánh:** ghép theo mẫu; model chưa fine-tune. Thử bỏ đoạn nguồn; bỏ ví dụ thiếu nguồn.
- **Đạt khi:** có nguồn ≥ 95%, cảnh báo đúng ≥ 90%, đủ ý ≥ 80%, hơn cách so sánh ≥ 5 điểm. Kèm khoảng tin cậy 95% và phân tích ≥ 20 lỗi.
- **Máy:** RTX 2060 6 GB, Ryzen 9 4900HS, RAM 15,4 GB; dự kiến ≤ 4 giờ/lần train; chạy nội bộ, không API ngoài.
- **Cần hỏi:** lấy dữ liệu ở đâu, ai cho phép, ai gán nhãn?