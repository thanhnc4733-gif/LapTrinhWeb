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
    """Đọc JSON từ câu trả lời. Hỏng định dạng thì trả None."""
    try:
        draft = json.loads(text[text.index("{"): text.rindex("}") + 1])
    except ValueError:
        return None
    steps = draft.get("steps")
    if not isinstance(steps, list) or not all(isinstance(s, dict) for s in steps):
        return None
    return draft
