"""AI-02. Chỉ xử lý nguồn đã được duyệt, dùng mã giả danh thay cho PII."""
import hashlib
import json
import re
import sys
import unicodedata
from pathlib import Path
from redact import redact
from schema import validate, META


def clean_text(text, private_values=()):
    text = unicodedata.normalize("NFC", text)
    for value in sorted(private_values, key=len, reverse=True):
        words = unicodedata.normalize("NFC", value).split()
        pattern = r"\s+".join(map(re.escape, words))
        if not pattern:
            raise ValueError("Giá trị riêng rỗng")
        text = re.sub(pattern, "[RIENG]", text, flags=re.I)
    return redact(text)[0]


def clean(record):
    if validate(record):
        raise ValueError("Hồ sơ không hợp lệ")
    private = record.get("private_values", [])
    # Chỉ giữ mã giả danh, không lưu lại danh sách giá trị cần che.
    keys = (META & record.keys()) | {"case_id", "thread_id"}
    ids = [record[k] for k in keys] + [n["id"] for n in record["notes"]]
    if any(clean_text(i, private) != i for i in ids):
        raise ValueError("Mã chứa thông tin riêng")
    def walk(value, key=""):
        if key in keys | {"id", "kind", "status", "source_id"}:
            return value
        if isinstance(value, str):
            return clean_text(value, private)
        if isinstance(value, list):
            return [walk(v) for v in value]
        if isinstance(value, dict):
            return {k: walk(v, k) for k, v in value.items() if k != "private_values"}
        return value
    result = walk(record)
    if validate(result):
        raise ValueError("Cần kiểm tra lại trích dẫn sau khi che")
    return result


def grouping_keys(r):
    yield ("thread", r["thread_id"])
    for k in ("case_id", "root_case_id", "variant_of"):
        if r.get(k):
            yield ("case", r[k])
    for k in ("document_id", "record_id"):
        if r.get(k):
            yield (k, r[k])
    # Gộp cả bản sao đã che PII dù có thread_id khác.
    if r.get("notes"):
        key = sorted((n["kind"], " ".join(unicodedata.normalize("NFC", n["text"]).casefold().split()))
                     for n in r["notes"])
        yield ("notes", tuple(key))


def split(records):
    parent = list(range(len(records)))
    def root(i):
        while i != parent[i]:
            parent[i] = parent[parent[i]]
            i = parent[i]
        return i
    seen = {}
    for i, row in enumerate(records):
        for key in grouping_keys(row):
            parent[root(i)] = root(seen.setdefault(key, i))
    groups = {}
    for i, row in enumerate(records):
        groups.setdefault(root(i), []).append(row)
    def rank(rows):
        return hashlib.sha256(min(r["thread_id"] for r in rows).encode()).digest()
    ordered = sorted(groups.values(), key=rank)
    n = len(ordered)
    a, b = round(n * .7), round(n * .8)
    if n >= 3:
        a = min(a, n - 2)
        b = min(n - 1, max(a + 1, b))
    parts = {"train": ordered[:a], "validation": ordered[a:b], "test": ordered[b:]}
    return {k: [r for group in v for r in sorted(group, key=lambda x: x.get("case_id", ""))]
            for k, v in parts.items()}


def read_jsonl(path):
    return [json.loads(line) for line in Path(path).read_text(encoding="utf-8-sig").splitlines()
            if line.strip()]


def write_jsonl(path, items):
    data = "".join(json.dumps(r, ensure_ascii=False) + "\n" for r in items).encode("utf-8")
    Path(path).write_bytes(data)
    return hashlib.sha256(data).hexdigest()


def main(input_file, output_dir):
    records = []
    for i, r in enumerate(read_jsonl(input_file), 1):
        if validate(r) or r.get("publication_allowed") is not True or r.get("reviewed") is not True:
            sys.exit(f"Hồ sơ {i} sai định dạng, thiếu quyền công bố hoặc chưa được duyệt")
        records.append(clean(r))
    if not records or len({r["case_id"] for r in records}) != len(records):
        sys.exit("Dữ liệu rỗng hoặc trùng case_id")
    parts = split(records)
    if not all(parts.values()):
        sys.exit("Cần ít nhất 3 nhóm nguồn độc lập")
    out = Path(output_dir)
    out.mkdir(parents=True, exist_ok=True)
    # G0 cần kiểm tra thủ công cả quyền nguồn, chất lượng nhãn và tập test độc lập.
    manifest = {"schema": "knw-ai02-w2.1", "gate": "G0_PENDING", "splits": {}}
    for name, items in parts.items():
        manifest["splits"][name] = {
            "count": len(items), "case_ids": [r["case_id"] for r in items],
            "unanswerable": sum(not r["answerable"] for r in items),
            "sha256": write_jsonl(out / f"{name}.jsonl", items),
        }
    (out / "manifest.json").write_text(json.dumps(manifest, indent=2), encoding="utf-8")
    print("G0_PENDING", {k: len(v) for k, v in parts.items()})


if __name__ == "__main__":
    main(sys.argv[1], sys.argv[2])
