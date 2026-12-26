# KNW-AI-01 (FR-06, MF-06, AC-06): Kế hoạch thử nghiệm tuần 1 (nháp)
Người làm: Lê Quốc Vinh (LeVinh). Người review: Tuâns, Tranan, Thành (chưa review).

- **Mục tiêu:** khi người dùng nhập câu hỏi tìm tri thức, AI tìm các bài/đoạn đã công bố, đúng phiên bản hiện hành và người đó có quyền xem; trả về top-k kèm đoạn giải thích và mã bài/phiên bản. Nếu không có bài phù hợp thì báo không tìm thấy (`abstained`), không tự bịa.
- **Đầu vào:** câu hỏi, các bài/đoạn đã công bố, danh mục/thẻ, phiên bản và quyền của người hỏi tại thời điểm tìm. **Đáp án:** độ liên quan câu hỏi - bài/đoạn do người gán (có nhãn không có đáp án).
- **Dữ liệu:** theo đề bài cần tối thiểu 500 câu hỏi (contexts), 2.000 bài/đoạn ứng viên, 5.000 cặp có nhãn, 100 câu test và ít nhất 30% hard negatives (trùng từ khóa nhưng khác điều kiện). Chia tập theo nhóm bài nguồn để tránh rò rỉ dữ liệu giữa train và test. **Hiện chưa có dữ liệu thật**, chưa có file hash.
- **Ca khó cần kiểm tra:** bài đã lưu trữ/thu hồi, 2 phiên bản mâu thuẫn, câu hỏi tiếng Việt không dấu, câu hỏi nhiều ý, quyền xem vừa thay đổi (và có ca test 2 lỗi xảy ra cùng lúc).
- **Model dự kiến:** tự fine-tune dual encoder từ model đa ngữ nhẹ (`intfloat/multilingual-e5-small` hoặc `BAAI/bge-m3` với LoRA cho vừa 6 GB VRAM) có dùng hard negatives; thử 3 seed (42, 123, 2026), learning rate 2e-5 / 5e-5 (hoặc 1e-4 với LoRA), tối đa 3-5 epoch.
- **So sánh (baseline và ablation):**
  - 2 baseline: tìm theo BM25 (đã làm nháp bản cơ bản tuần 1) và dùng model embedding đóng băng chưa fine-tune.
  - 2 ablation: thử bỏ hard negatives khi train; thử đóng băng encoder hoặc bỏ thông tin danh mục/phiên bản.
- **Mức đạt theo đề bài (chờ chốt G0):** NDCG@5 >= 0,65, Recall@5 >= 0,80, cao hơn baseline tốt nhất ít nhất 5 điểm phần trăm; báo cáo thêm MRR, độ chính xác câu không có đáp án, khoảng tin cậy 95% và phân tích ít nhất 20 lỗi thật.
- **Máy của mình:** CPU Intel Core 5 210H, RAM 23,6 GB, GPU RTX 3050 6 GB; hiện có Python 3.12, chưa cài PyTorch với Docker (tuần sau mình cài thêm). Chạy nội bộ trên máy, không gọi API bên ngoài.
- **Phối hợp nhóm:** dùng bảng bài viết của Thành, lọc quyền và danh mục với Tuấn, thống nhất phần chạy `AIRun` chung với An ở tuần 2.
- **Cần hỏi thầy (G0):** nguồn dữ liệu huấn luyện lấy ở đâu cho hợp lệ? Nếu không gom đủ 5.000 cặp thì có được xin giảm quy mô trước khi train không? Quyền đọc bài chia theo role hay theo từng tài khoản?
