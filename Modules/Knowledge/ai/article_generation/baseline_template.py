"""Baseline 1: ghép bài theo mẫu, không dùng AI.

Chạy: python baseline_template.py output/test.jsonl output/pred_template.jsonl
"""
import sys

from prepare import read_jsonl, write_jsonl


def generate(record):
    def pick(kind):
        return [n for n in record["notes"] if n["kind"] == kind]

    def join(kind):
        return " ".join(n["text"] for n in pick(kind))

    steps = [{"text": n["text"], "source_id": n["id"], "quote": n["text"]} for n in pick("solution")]
    return {
        "problem": join("problem"),
        "condition": join("condition"),
        "steps": steps,
        "limits": join("limit"),
        "warning": None if steps else "Thiếu cách xử lý đã xác nhận.",
    }


if __name__ == "__main__":
    rows = [{"case_id": r["case_id"], "draft": generate(r)} for r in read_jsonl(sys.argv[1])]
    write_jsonl(sys.argv[2], rows)
