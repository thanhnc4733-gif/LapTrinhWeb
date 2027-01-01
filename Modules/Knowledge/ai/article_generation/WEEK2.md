# AI-02 tuần 2

Đã có: định dạng dữ liệu và hướng dẫn gán nhãn, source span, che thông tin trên dữ liệu thử,
chia tập kèm manifest, baseline mẫu, script baseline model nền, chuẩn bị dữ liệu fine-tune,
nháp hợp đồng AIRun.

Chưa có: dữ liệu thật; chưa chạy model nền; chưa train; hợp đồng AIRun chưa được duyệt.

Chạy thử (trong thư mục này):

    python -m unittest discover -v
    python prepare.py samples/fake_cases.jsonl output
    python finetune_data.py output
    python baseline_template.py output/test.jsonl output/pred_template.jsonl
    python evaluate.py output/test.jsonl output/pred_template.jsonl

## Bổ sung tuần 2 — AI-02

- Chỉ dùng mã giả danh. Trước khi chạy prepare, người phụ trách xác minh quyền nguồn và nhãn, rồi đặt hai trường boolean publication_allowed và reviewed. Không tự đánh dấu dữ liệu thật. Cờ trong 10 mẫu FAKE chỉ mô phỏng quy trình.
- Khi có nhiều biến thể, khai báo root_case_id, variant_of, document_id hoặc record_id chung. Chia theo nhóm liên thông, gồm cả thread và ghi chú trùng sau khi che. Tỉ lệ 70/10/20 là mục tiêu theo nhóm, số dòng có thể lệch.
- Lệnh baseline_model chỉ dùng dữ liệu đã qua prepare. Không lưu trường raw. Chưa có kiểm định đầy đủ về PII hay tính đúng nghĩa của model. Kết quả không cấp quyền công bố.
- Mỗi lần chạy dùng thư mục đầu ra trống, giữ ngoài Git. Nếu kiểm tra lỗi, không dùng lại kết quả cũ. Dữ liệu mô phỏng chỉ thử quy trình. G0 vẫn chờ xác minh 500 cặp, 100 ca test độc lập, ít nhất 20% thiếu hoặc mâu thuẫn nguồn cùng các điều kiện gán nhãn của đề bài.
