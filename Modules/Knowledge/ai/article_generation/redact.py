import ipaddress
import re


# Các trường thông tin cá nhân cần nhận diện
FIELDS = {
    "MAT_KHAU": (
        r"mật khẩu|password|(?:access[_ -]?|refresh[_ -]?)?token|"
        r"api[_ -]?key|authorization"
    ),
    "HO_TEN": r"họ và tên|họ tên|tên khách hàng|tên",
    "DIA_CHI": r"địa chỉ",
    "TAI_KHOAN": r"số tài khoản|tài khoản|tên người dùng|username",
    "MA_KHACH": r"mã khách(?: hàng)?|customer[_ -]?id",
    "MA_DON": r"mã đơn(?: hàng)?|order[_ -]?id",
    "CCCD": r"cccd|cmnd",
    "GIAY_TO": r"hộ chiếu|passport",
}


# Dấu phân cách giữa tên trường và giá trị
SEP = r"(?:[ \t]+là\b[ \t]*[:=]?|[ \t]*[:=])[ \t]*"

NAMES = "|".join(FIELDS.values()) + r"|email|sđt|số điện thoại|ip"

END = rf"(?=[;\r\n]|\Z|[ \t,]+(?:{NAMES}){SEP})"


# Nhận diện mật khẩu và token
SECRET = r"""(?:Bearer[ \t]+)?(?:"[^"\r\n]*"|'[^'\r\n]*'|[^\s,;]+)"""


# Quy tắc nhận diện giá trị
VALUES = {
    "MAT_KHAU": SECRET,
    "HO_TEN": r"[^;\r\n]+?" + END,
    "DIA_CHI": r"[^;\r\n]+?" + END,
    "TAI_KHOAN": r"\d+(?:[ -]\d+)+(?!\w)|[^\s,;]+",
    "CCCD": r"\d(?:[ -]?\d){11}(?!\d)|\d(?:[ -]?\d){8}(?!\d)",
}


# Khởi tạo danh sách quy tắc
RULES = []

for key, names in FIELDS.items():
    value = VALUES.get(key, r"[^\s,;]+")

    pattern = (
        rf"(?<!\w)(?P<prefix>(?:{names}){SEP})(?:{value})"
    )

    RULES.append(
        (key, re.compile(pattern, re.IGNORECASE))
    )


# Các thông tin có thể nhận diện không cần nhãn
RULES.extend([
    # Email
    (
        "EMAIL",
        re.compile(
            r"[\w.+-]+@[\w-]+(?:\.[\w-]+)+"
        )
    ),

    # Địa chỉ IPv4
    (
        "IP",
        re.compile(
            r"(?<![\w.])(?:\d{1,3}\.){3}"
            r"\d{1,3}(?!\w|\.\d)"
        )
    ),

    # Địa chỉ IPv6
    (
        "IP",
        re.compile(
            r"(?i)(?<![\w:])"
            r"(?:[a-f0-9]{0,4}:){2,7}"
            r"[a-f0-9]{0,4}(?![\w:])"
        )
    ),

    # Căn cước công dân
    (
        "CCCD",
        re.compile(
            r"(?<!\d)\d{12}(?!\d)"
        )
    ),

    # Số điện thoại Việt Nam
    (
        "SDT",
        re.compile(
            r"(?<!\d)(?:\+84[ .-]?|0)"
            r"\d(?:[ .-]?\d){8}(?!\d)"
        )
    ),
])


def redact(text):
    """
    Che thông tin cá nhân trước khi xử lý dữ liệu AI.

    Đầu vào:
        text: Văn bản cần xử lý.

    Đầu ra:
        text: Văn bản đã được che thông tin.
        report: Thống kê số lượng thông tin đã che.
    """

    report = {}

    def replace(match, label):
        prefix = match.groupdict().get("prefix", "")

        masked = prefix + f"[{label}]"

        # Không xử lý lại thông tin đã được che
        if match.group().rstrip() == masked:
            return match.group()

        # Kiểm tra tính hợp lệ của địa chỉ IP
        if label == "IP":
            try:
                ipaddress.ip_address(match.group())

            except ValueError:
                return match.group()

            # Hạn chế nhầm phiên bản phần mềm với IP
            before = match.string[:match.start()]

            if re.search(
                r"(?i)\b(?:phiên bản|version|ver)\s*[:=]?\s*$",
                before
            ):
                return match.group()

        # Thống kê số lượng thông tin đã che
        report[label] = report.get(label, 0) + 1

        return masked

    # Thực hiện che thông tin theo từng quy tắc
    for label, pattern in RULES:
        text = pattern.sub(
            lambda m, tag=label: replace(m, tag),
            text
        )

    return text, report