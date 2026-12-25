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

class RedactExtraTest(unittest.TestCase):

    def test_ho_ten(self):
        text, _ = redact("Họ tên: Nguyễn Văn A")
        self.assertEqual(text, "Họ tên: [HO_TEN]")

    def test_dia_chi(self):
        text, _ = redact(
            "Địa chỉ: 12 đường A, phường B; Ghi chú: OK"
        )
        self.assertEqual(
            text, "Địa chỉ: [DIA_CHI]; Ghi chú: OK"
        )

    def test_ma_khach_va_don(self):
        text, _ = redact(
            "Mã khách hàng: KH001; Mã đơn: DH001"
        )
        self.assertEqual(
            text,
            "Mã khách hàng: [MA_KHACH]; Mã đơn: [MA_DON]"
        )

    def test_tai_khoan(self):
        text, _ = redact(
            "Số tài khoản: 1234 5678 9000"
        )
        self.assertEqual(
            text, "Số tài khoản: [TAI_KHOAN]"
        )

    def test_giay_to(self):
        text, _ = redact(
            "Hộ chiếu: X1234567; CCCD: 012 345 678 901"
        )
        self.assertEqual(
            text, "Hộ chiếu: [GIAY_TO]; CCCD: [CCCD]"
        )

    def test_token_va_mat_khau(self):
        text, report = redact(
            'Authorization: Bearer demo; password: "hai tu"'
        )
        self.assertEqual(
            text,
            "Authorization: [MAT_KHAU]; password: [MAT_KHAU]"
        )
        self.assertEqual(report, {"MAT_KHAU": 2})

    def test_ipv6(self):
        text, _ = redact("IP: 2001:db8::1")
        self.assertEqual(text, "IP: [IP]")

    def test_phien_ban(self):
        text = "Phiên bản 1.2.3.4"
        self.assertEqual(redact(text), (text, {}))

    def test_hai_truong(self):
        text, report = redact(
            "Họ tên: Nguyễn Văn A, email: demo@example.com"
        )
        self.assertEqual(
            text, "Họ tên: [HO_TEN], email: [EMAIL]"
        )
        self.assertEqual(
            report, {"HO_TEN": 1, "EMAIL": 1}
        )

    def test_che_lan_hai(self):
        text, _ = redact(
            "Họ tên: Nguyễn Văn A; Mật khẩu: demo"
        )
        self.assertEqual(
            text, "Họ tên: [HO_TEN]; Mật khẩu: [MAT_KHAU]"
        )
        self.assertEqual(redact(text), (text, {}))
if __name__ == "__main__":
    unittest.main()
