import unittest

from redact import redact


class RedactTest(unittest.TestCase):
    def test_email_va_so_dien_thoai(self):
        text, report = redact("Gửi an@example.com, gọi 0901 234 567.")
        self.assertEqual(text, "Gửi [EMAIL], gọi [SDT].")
        self.assertEqual(report, {"EMAIL": 1, "SDT": 1})

    def test_mat_khau_ip_cccd(self):
        text, _ = redact("Mật khẩu: abc123 máy 192.168.1.10 CCCD 079123456789")
        self.assertEqual(text, "Mật khẩu: [MAT_KHAU] máy [IP] CCCD [CCCD]")

    def test_cach_viet_khac(self):
        text, _ = redact("Gọi +84 901 234 567, mật khẩu là: abc123")
        self.assertEqual(text, "Gọi [SDT], mật khẩu là: [MAT_KHAU]")
        
    def test_khong_che_nham(self):
        text = "Lỗi xảy ra ở phiên bản 2.5 sau 30 phút."
        self.assertEqual(redact(text), (text, {}))


if __name__ == "__main__":
    unittest.main()
