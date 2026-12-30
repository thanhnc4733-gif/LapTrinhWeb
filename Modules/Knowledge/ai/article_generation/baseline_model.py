"""Baseline 2: model nền CHƯA fine-tune, chạy trên máy, không gọi API.

Cần: pip install torch transformers, và thư mục model đã tải sẵn.
Chạy: python baseline_model.py <thư_mục_model> output/test.jsonl output/pred_base.jsonl
"""
import sys

from prepare import read_jsonl, write_jsonl
from prompting import messages, parse


def main(model_dir, input_file, output_file):
    import torch
    from transformers import AutoModelForCausalLM, AutoTokenizer

    device = "cuda" if torch.cuda.is_available() else "cpu"
    tokenizer = AutoTokenizer.from_pretrained(model_dir, local_files_only=True)
    model = AutoModelForCausalLM.from_pretrained(
        model_dir, local_files_only=True,
        torch_dtype=torch.float16 if device == "cuda" else torch.float32,
    ).to(device)

    rows = []
    for record in read_jsonl(input_file):
        prompt = tokenizer.apply_chat_template(messages(record), tokenize=False, add_generation_prompt=True)
        inputs = tokenizer(prompt, return_tensors="pt", add_special_tokens=False).to(device)
        output = model.generate(**inputs, max_new_tokens=512, do_sample=False)
        text = tokenizer.decode(output[0][inputs["input_ids"].shape[1]:], skip_special_tokens=True)
        rows.append({"case_id": record["case_id"], "draft": parse(text), "raw": text})
    write_jsonl(output_file, rows)


if __name__ == "__main__":
    main(*sys.argv[1:4])
