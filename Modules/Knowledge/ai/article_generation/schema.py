"""Định dạng và kiểm tra một cặp hồ sơ - bài viết (KNW-AI-02)."""

KINDS = {"problem", "condition", "tried_failed", "solution", "limit"}


def validate(record):
    """Trả về danh sách lỗi. Danh sách rỗng nghĩa là hợp lệ."""
    required = ("case_id", "thread_id", "status", "notes", "answerable", "article")
    errors = [f"thiếu trường {f}" for f in required if f not in record]
    if errors:
        return errors
    if record["status"] != "closed_confirmed":
        errors.append("hồ sơ chưa đóng và xác nhận")

    notes = {}
    for note in record["notes"]:
        if note.get("kind") not in KINDS or not note.get("text"):
            errors.append(f"ghi chú sai: {note.get('id')}")
        elif note.get("id") in notes:
            errors.append(f"trùng id ghi chú: {note['id']}")
        else:
            notes[note.get("id")] = note

    steps = record["article"].get("steps", [])
    if record["answerable"] and not steps:
        errors.append("trả lời được nhưng không có bước xử lý")
    if not record["answerable"] and steps:
        errors.append("thiếu nguồn thì không được có bước xử lý")
    for step in steps:
        note = notes.get(step.get("source_id"))
        quote = step.get("quote")
        # Source span: đoạn trích phải nằm nguyên văn trong ghi chú "solution".
        if not note or note["kind"] != "solution" or not quote or quote not in note["text"]:
            errors.append(f"bước không có nguồn hợp lệ: {step.get('text')}")
    return errors
