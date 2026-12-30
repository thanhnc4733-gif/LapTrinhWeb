"""Kiểm tra, che thông tin riêng, chia tập và ghi manifest.

Chạy: python prepare.py samples/fake_cases.jsonl output
"""
import hashlib
import json
import re
import sys
from pathlib import Path

from redact import redact
from schema import validate


def clean_text(text, private_values=()):
    # Che các giá trị riêng đã biết trước (tên khách, địa chỉ...), chuỗi dài trước.
    for value in sorted(private_values, key=len, reverse=True):
        text = re.sub(rf"(?<!\w){re.escape(value)}(?!\w)", "[RIENG]", text, flags=re.IGNORECASE)
    return redact(text)[0]


def clean(record):
    """Che mọi đoạn nội dung, giữ nguyên mã định danh."""
    private = record.get("private_values", [])

    def walk(value, key=""):
        if key.endswith("_id") or key in ("id", "kind", "status"):
            return value
        if isinstance(value, str):
            return clean_text(value, private)
        if isinstance(value, list):
            return [walk(v) for v in value]
        if isinstance(value, dict):
            return {k: walk(v, k) for k, v in value.items()}
        return value

    return walk({k: v for k, v in record.items() if k != "private_values"})


def split(records):
    """Chia 70/10/20 theo thread_id để một luồng không nằm ở hai tập."""
    threads = sorted({r["thread_id"] for r in records},
                     key=lambda t: hashlib.sha256(t.encode()).hexdigest())
    a, b = round(len(threads) * 0.7), round(len(threads) * 0.8)
    groups = {"train": threads[:a], "validation": threads[a:b], "test": threads[b:]}
    return {name: [r for r in records if r["thread_id"] in ids] for name, ids in groups.items()}


def read_jsonl(path):
    return [json.loads(line) for line in Path(path).read_text(encoding="utf-8").splitlines() if line.strip()]


def write_jsonl(path, items):
    data = "".join(json.dumps(r, ensure_ascii=False) + "\n" for r in items).encode("utf-8")
    Path(path).write_bytes(data)
    return hashlib.sha256(data).hexdigest()


def main(input_file, output_dir):
    records = [clean(r) if not validate(r) else r for r in read_jsonl(input_file)]
    # Kiểm tra lại sau khi che, vì che có thể làm đoạn trích không còn khớp.
    for r in records:
        errors = validate(r)
        if errors:
            sys.exit(f"{r.get('case_id')}: {'; '.join(errors)}")
    ids = [r["case_id"] for r in records]
    if len(ids) != len(set(ids)):
        sys.exit("trùng case_id")

    out = Path(output_dir)
    out.mkdir(parents=True, exist_ok=True)
    manifest = {"source": Path(input_file).name, "splits": {}}
    for name, items in split(records).items():
        manifest["splits"][name] = {
            "count": len(items),
            "case_ids": [r["case_id"] for r in items],
            "sha256": write_jsonl(out / f"{name}.jsonl", items),
        }
    (out / "manifest.json").write_text(json.dumps(manifest, indent=2), encoding="utf-8")
    print({k: v["count"] for k, v in manifest["splits"].items()})


if __name__ == "__main__":
    main(sys.argv[1], sys.argv[2])
