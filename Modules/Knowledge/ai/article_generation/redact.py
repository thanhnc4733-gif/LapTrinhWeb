"""Che thông tin riêng trong hồ sơ trước khi đưa cho AI (KNW-AI-02).

Lưu ý: chỉ che được thông tin có dạng cố định. Họ tên và địa chỉ
KHÔNG che được bằng cách này, cần người kiểm tra lại.
"""
import re

# Thứ tự quan trọng: che email trước để phần số trong email không bị nhận nhầm.
RULES = [
    ("EMAIL", re.compile(r"[\w.+-]+@[\w-]+(?:\.[\w-]+)+")),
    ("MAT_KHAU", re.compile(r"(?i)((?:mật khẩu|password|token)(?:\s*(?:là|:|=))+\s*)(\S+)")),
    ("IP", re.compile(r"(?<![\d.])(?:\d{1,3}\.){3}\d{1,3}(?!\.?\d)")),
    ("SDT", re.compile(r"(?<!\d)(?:\+84[ .-]?|0)\d(?:[ .-]?\d){8}(?!\d)")),
    ("CCCD", re.compile(r"(?<!\d)\d{12}(?!\d)")),
]


def redact(text):
    """Trả về (văn bản đã che, số lần che theo từng loại)."""
    report = {}
    for label, pattern in RULES:
        # Với mật khẩu thì giữ lại chữ "mật khẩu:" và chỉ che giá trị.
        repl = rf"\1[{label}]" if label == "MAT_KHAU" else f"[{label}]"
        text, count = pattern.subn(repl, text)
        if count:
            report[label] = count
    return text, report
