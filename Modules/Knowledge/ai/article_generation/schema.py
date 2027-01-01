"""AI-02. Không đưa nội dung riêng tư vào thông báo lỗi."""
import re
from redact import redact

KINDS = {"problem", "condition", "tried_failed", "solution", "limit"}
TEXT_KEYS = {"problem", "condition", "limits"}
META = {"root_case_id", "document_id", "record_id", "variant_of"}
FIELDS = META | {"case_id", "thread_id", "status", "notes", "answerable", "article",
                 "private_values", "publication_allowed", "reviewed"}


def text(value):
    return isinstance(value, str) and bool(value.strip())


def identifier(value):
    return (text(value) and re.fullmatch(r"[A-Za-z0-9_-]{1,100}", value) is not None
            and redact(value)[0] == value)


def step_valid(step):
    return (isinstance(step, dict) and set(step) == {"text", "quote", "source_id"}
            and identifier(step["source_id"]) and text(step["text"]) and text(step["quote"]))


def draft_valid(draft):
    return (isinstance(draft, dict) and set(draft) == TEXT_KEYS | {"steps", "warning"}
            and all(isinstance(draft[k], str) for k in TEXT_KEYS)
            and isinstance(draft["steps"], list) and all(map(step_valid, draft["steps"]))
            and (draft["warning"] is None or text(draft["warning"]))
            and bool(draft["steps"] or draft["warning"]))


def validate(record):
    if not isinstance(record, dict) or set(record) - FIELDS:
        return ["Cấu trúc hồ sơ không hợp lệ"]
    if any(not identifier(record.get(k)) for k in (META & record.keys()) | {"case_id", "thread_id"}):
        return ["Cần mã giả danh hợp lệ"]
    if record.get("status") != "closed_confirmed" or type(record.get("answerable")) is not bool:
        return ["Kiểm tra trạng thái và nhãn boolean"]
    for field in ("publication_allowed", "reviewed"):
        if field in record and record[field] is not True:
            return ["Nguồn chưa được phép hoặc chưa duyệt"]
    private = record.get("private_values", [])
    if not isinstance(private, list) or not all(map(text, private)):
        return ["private_values phải là danh sách chuỗi không rỗng"]
    if not isinstance(record.get("notes"), list) or not record["notes"]:
        return ["Thiếu ghi chú"]
    notes = {}
    for n in record["notes"]:
        if (not isinstance(n, dict) or set(n) != {"id", "kind", "text"}
                or not identifier(n["id"]) or n["id"] in notes
                or not text(n["kind"]) or n["kind"] not in KINDS or not text(n["text"])):
            return ["Ghi chú sai hoặc trùng mã"]
        notes[n["id"]] = n
    article = record.get("article")
    if (not isinstance(article, dict) or set(article) - TEXT_KEYS - {"steps"}
            or not isinstance(article.get("steps"), list)
            or any(not isinstance(article[k], str) for k in TEXT_KEYS & article.keys())):
        return ["Nhãn bài viết không hợp lệ"]
    if bool(article["steps"]) != record["answerable"]:
        return ["Nhãn answerable không khớp danh sách bước"]
    for step in article["steps"]:
        if not step_valid(step):
            return ["Thiếu nội dung, mã nguồn hoặc trích dẫn"]
        n = notes.get(step["source_id"])
        if not n or n["kind"] != "solution" or step["quote"] not in n["text"]:
            return ["Trích dẫn phải có trong giải pháp đã xác nhận"]
    return []
