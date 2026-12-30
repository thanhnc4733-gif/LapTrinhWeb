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
