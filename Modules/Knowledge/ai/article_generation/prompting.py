"""Cách đưa hồ sơ cho model và đọc câu trả lời. Dùng chung cho baseline 2 và fine-tune."""
import json

SYSTEM = (
    "Viết nháp bài tri thức từ hồ sơ. Chỉ dùng thông tin trong hồ sơ. "
    "Trả về JSON gồm problem, condition, steps (text, source_id, quote), limits, warning. "
    "Không có ghi chú solution thì steps rỗng và warning nêu rõ thiếu gì."
)


def messages(record):
    notes = "\n".join(f"[{n['id']}] ({n['kind']}) {n['text']}" for n in record["notes"])
    return [{"role": "system", "content": SYSTEM}, {"role": "user", "content": notes}]


def parse(text):
    """Không lưu JSON thô hoặc bản nháp sai định dạng."""
    from schema import draft_valid
    if not isinstance(text, str):
        return None
    try:
        draft = json.loads(text)
    except (ValueError, RecursionError):
        return None
    if not draft_valid(draft):
        return None
    # Không lưu bản sinh có thông tin nhạy cảm mà bộ che hiện tại nhận diện được.
    from redact import redact
    fields = [draft[k] for k in ("problem", "condition", "limits", "warning")]
    fields.extend(v for step in draft["steps"] for v in step.values())
    if any(v and redact(v)[0] != v for v in fields):
        return None
    return draft
