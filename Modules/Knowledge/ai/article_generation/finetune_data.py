"""Chuẩn bị dữ liệu fine-tune từ train/validation (KHÔNG đụng tập test).

Chạy: python finetune_data.py output
"""
import json
import sys
from pathlib import Path

from prepare import read_jsonl, write_jsonl
from prompting import messages


def to_example(record):
    article = record["article"]
    target = {
        "problem": article.get("problem", ""),
        "condition": article.get("condition", ""),
        "steps": article["steps"],
        "limits": article.get("limits", ""),
        "warning": None if record["answerable"] else "Thiếu cách xử lý đã xác nhận.",
    }
    answer = {"role": "assistant", "content": json.dumps(target, ensure_ascii=False)}
    return {"case_id": record["case_id"], "messages": messages(record) + [answer]}


if __name__ == "__main__":
    out = Path(sys.argv[1])
    for name in ("train", "validation"):
        write_jsonl(out / f"ft_{name}.jsonl", [to_example(r) for r in read_jsonl(out / f"{name}.jsonl")])
