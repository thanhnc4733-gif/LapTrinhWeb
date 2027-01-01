"""Chấm định dạng và trích dẫn. Nội dung đúng nghĩa vẫn cần người rà soát."""
import sys
from prepare import read_jsonl
from schema import draft_valid, identifier


def evaluate(records, predictions):
    ids = {r["case_id"] for r in records}
    if len(ids) != len(records):
        raise ValueError("Trùng case_id trong nhãn")
    drafts = {}
    for pred in predictions:
        key = pred.get("case_id") if isinstance(pred, dict) else None
        if not identifier(key) or key not in ids or key in drafts:
            raise ValueError("Mã dự đoán sai, thừa hoặc trùng")
        drafts[key] = pred.get("draft")
    invalid = steps = cited = missing = abstained = 0
    for record in records:
        draft = drafts.get(record["case_id"])
        missing += not record["answerable"]
        if not draft_valid(draft):
            invalid += 1
            continue
        notes = {n["id"]: n for n in record["notes"] if n["kind"] == "solution"}
        for step in draft["steps"]:
            steps += 1
            note = notes.get(step["source_id"])
            cited += bool(note and step["quote"] in note["text"])
        if not record["answerable"]:
            abstained += bool(draft["warning"]) and not draft["steps"]
    return {"samples": len(records), "invalid_output": invalid, "steps": steps,
            "citation_rate": cited / steps if steps else None,
            "abstain_rate": abstained / missing if missing else None}


if __name__ == "__main__":
    print(evaluate(read_jsonl(sys.argv[1]), read_jsonl(sys.argv[2])))
