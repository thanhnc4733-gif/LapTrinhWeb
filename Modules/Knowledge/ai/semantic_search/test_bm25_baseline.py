import unittest

from bm25_baseline import (
    bo_dau,
    kiem_tra_lai_quyen,
    loc_bai_hop_le,
    tim_kiem_bm25,
)


def du_lieu_mau():
    # Dữ liệu nhỏ để chạy thử unit test, không phải tập train/test của model.
    return [
        {
            "article_id": 101,
            "version_id": 2,
            "published_version_id": 2,
            "status": "published",
            "title": "Quy trình xin nghỉ phép năm nội bộ",
            "category": "Nhân sự",
            "tags": ["nghỉ phép", "HR"],
            "content": "Nhân viên gửi đơn xin nghỉ phép năm trên ERP trước 3 ngày làm việc.",
            "visibility": "public_internal",
            "author_id": 1,
            "allowed_roles": [],
            "allowed_user_ids": [],
        },
        {
            "article_id": 101,
            "version_id": 1,
            "published_version_id": 2,
            "status": "published",
            "title": "Quy trình xin nghỉ phép năm (bản cũ)",
            "category": "Nhân sự",
            "tags": ["nghỉ phép"],
            "content": "Bản cũ không cần gửi đơn trước, chỉ nhắn tin báo.",
            "visibility": "public_internal",
            "author_id": 1,
            "allowed_roles": [],
            "allowed_user_ids": [],
        },
        {
            "article_id": 102,
            "version_id": 3,
            "published_version_id": 3,
            "status": "archived",
            "title": "Hướng dẫn cấp lại mật khẩu VPN (đã thu hồi)",
            "category": "IT",
            "tags": ["VPN", "mật khẩu"],
            "content": "Cách cũ cấp mật khẩu VPN qua email đã bỏ.",
            "visibility": "public_internal",
            "author_id": 2,
            "allowed_roles": [],
            "allowed_user_ids": [],
        },
        {
            "article_id": 103,
            "version_id": 1,
            "published_version_id": 1,
            "status": "published",
            "title": "Hướng dẫn đặt lại mật khẩu VPN qua Helpdesk",
            "category": "IT",
            "tags": ["VPN", "mật khẩu", "Helpdesk"],
            "content": "Khi quên mật khẩu VPN thì tạo phiếu Helpdesk để IT cấp lại.",
            "visibility": "public_internal",
            "author_id": 2,
            "allowed_roles": [],
            "allowed_user_ids": [],
        },
        {
            "article_id": 104,
            "version_id": 1,
            "published_version_id": 1,
            "status": "draft",
            "title": "Bản nháp chính sách thưởng Tết",
            "category": "Tài chính",
            "tags": ["nháp"],
            "content": "Bản nháp quy trình nghỉ phép và thưởng chưa công bố.",
            "visibility": "public_internal",
            "author_id": 3,
            "allowed_roles": [],
            "allowed_user_ids": [],
        },
        {
            "article_id": 105,
            "version_id": 1,
            "published_version_id": 1,
            "status": "published",
            "title": "Chính sách nghỉ phép riêng cho Ban giám đốc",
            "category": "Điều hành",
            "tags": ["nghỉ phép"],
            "content": "Chính sách riêng mã 9999 dành cho Ban giám đốc về nghỉ phép năm.",
            "visibility": "role_restricted",
            "author_id": 9,
            "allowed_roles": ["director"],
            "allowed_user_ids": [],
        },
        {
            "article_id": 106,
            "version_id": 1,
            "published_version_id": 1,
            "status": "published",
            "title": "Ghi chú riêng về nghỉ phép năm",
            "category": "Cá nhân",
            "tags": ["nghỉ phép"],
            "content": "Ghi chú cá nhân không chia sẻ.",
            "visibility": "private",
            "author_id": 88,
            "allowed_roles": [],
            "allowed_user_ids": [],
        },
    ]


class BM25BaselineTest(unittest.TestCase):
    def setUp(self):
        self.reader = {"user_id": 10, "roles": ["reader"], "co_quyen_module": True}
        self.director = {"user_id": 20, "roles": ["reader", "director"], "co_quyen_module": True}

    def test_bo_dau_tieng_viet(self):
        self.assertEqual(bo_dau("Đặt lại mật khẩu đường dẫn"), "dat lai mat khau duong dan")

    def test_loc_bai_nhap_luu_tru_va_khong_quyen(self):
        hop_le, bi_loai = loc_bai_hop_le(du_lieu_mau(), self.reader)
        ds_id = {(b["article_id"], b["version_id"]) for b in hop_le}
        self.assertEqual(ds_id, {(101, 2), (103, 1)})
        self.assertEqual(bi_loai, 5)

    def test_khong_lo_bai_rieng_tu_cho_reader(self):
        kq = tim_kiem_bm25("chính sách nghỉ phép Ban giám đốc mã 9999", du_lieu_mau(), self.reader)
        ds_id = [r["article_id"] for r in kq["results"]]
        self.assertNotIn(104, ds_id)
        self.assertNotIn(105, ds_id)
        self.assertNotIn(106, ds_id)

    def test_director_xem_duoc_bai_theo_role(self):
        kq = tim_kiem_bm25("chính sách nghỉ phép Ban giám đốc", du_lieu_mau(), self.director)
        self.assertEqual(kq["status"], "proposed")
        self.assertEqual(kq["results"][0]["article_id"], 105)

    def test_cau_hoi_tieng_viet_khong_dau(self):
        kq = tim_kiem_bm25("quy trinh xin nghi phep nam truoc may ngay", du_lieu_mau(), self.reader)
        self.assertEqual(kq["status"], "proposed")
        self.assertEqual(kq["results"][0]["article_id"], 101)
        self.assertEqual(kq["results"][0]["version_id"], 2)

    def test_nhieu_ca_kho_cung_luc(self):
        # Không dấu + hỏi 2 ý + có bài archived + có 2 phiên bản mâu thuẫn + bài không quyền
        cau_hoi = "xin nghi phep nam truoc may ngay va dat lai mat khau vpn qua helpdesk"
        kq = tim_kiem_bm25(cau_hoi, du_lieu_mau(), self.reader)
        self.assertEqual(kq["status"], "proposed")
        self.assertEqual(len(kq["cac_y"]), 2)
        ds_cap = [(r["article_id"], r["version_id"]) for r in kq["results"]]
        self.assertIn((101, 2), ds_cap)
        self.assertIn((103, 1), ds_cap)
        self.assertNotIn((101, 1), ds_cap)
        self.assertNotIn((102, 3), ds_cap)

    def test_khong_co_nguon_thi_abstain(self):
        kq = tim_kiem_bm25("cấu hình máy bay không người lái ngoài vũ trụ", du_lieu_mau(), self.reader)
        self.assertEqual(kq["status"], "abstained")
        self.assertEqual(kq["results"], [])

    def test_doi_quyen_hoac_phien_ban_thi_expired(self):
        kq = tim_kiem_bm25("nghỉ phép năm", du_lieu_mau(), self.director)
        self.assertEqual(kq["status"], "proposed")

        # Sau đó thu hồi role director và đổi bài 101 lên version 3
        user_sau = {"user_id": 20, "roles": ["reader"], "co_quyen_module": True}
        bai_moi = {
            101: {**du_lieu_mau()[0], "version_id": 3, "published_version_id": 3},
            105: du_lieu_mau()[5],
        }
        sau_kiem_tra = kiem_tra_lai_quyen(kq, user_sau, bai_moi)
        self.assertEqual(sau_kiem_tra["status"], "expired")
        self.assertEqual(sau_kiem_tra["results"], [])


if __name__ == "__main__":
    unittest.main()
