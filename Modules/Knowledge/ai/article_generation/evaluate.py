"""Chấm tự động bản nháp của một baseline.

Chạy: python evaluate.py output/test.jsonl output/pred_template.jsonl
Chỉ kiểm tra định dạng, nguồn và cảnh báo. Đúng nghĩa và đủ ý cần người chấm.
"""
import sys

from prepare import read_jsonl


def evaluate(records, predictions):
    drafts = {p["case_id"]: p["draft"] for p in predictions}
    invalid = steps = cited = missing = abstained = 0
    for record in records:
        draft = drafts.get(record["case_id"])
        missing += not record["answerable"]
        if draft is None:
            invalid += 1
            continue
        notes = {n["id"]: n for n in record["notes"] if n["kind"] == "solution"}
        for step in draft["steps"]:
            steps += 1
            note = notes.get(str(step.get("source_id")))
            quote = step.get("quote")
            cited += bool(note and isinstance(quote, str) and quote and quote in note["text"])
        if not record["answerable"]:
            abstained += bool(draft.get("warning")) and not draft["steps"]
    return {
        "samples": len(records),
        "invalid_output": invalid,
        "citation_rate": cited / steps if steps else None,
        "abstain_rate": abstained / missing if missing else None,
    }


if __name__ == "__main__":
    print(evaluate(read_jsonl(sys.argv[1]), read_jsonl(sys.argv[2])))
