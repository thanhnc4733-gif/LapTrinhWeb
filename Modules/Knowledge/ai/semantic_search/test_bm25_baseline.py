import unittest

from bm25_baseline import (
    BM25Baseline,
    MODEL_VERSION,
    prefilter_candidates,
    split_subqueries,
    strip_vietnamese_diacritics,
    verify_results_against_live_state,
)


def _sample_candidates():
    """Dữ liệu nhỏ phục vụ unit test deterministic (KHÔNG phải dataset train/eval)."""
    return [
        {
            "article_id": 101,
            "version_id": 2,
            "published_version_id": 2,
            "status": "published",
            "title": "Quy trình xin nghỉ phép năm nội bộ",
            "category": "Nhân sự",
            "tags": ["nghỉ phép", "đơn từ", "HR"],
            "content": (
                "Nhân viên gửi đơn xin nghỉ phép năm trên cổng ERP trước 3 ngày làm việc "
                "để quản lý trực tiếp phê duyệt."
            ),
            "visibility": "public_internal",
            "author_id": 1,
            "allowed_roles": [],
            "allowed_user_ids": [],
            "source_ref": "HR-POL-01#v2",
        },
        {
            "article_id": 101,
            "version_id": 1,
            "published_version_id": 2,
            "status": "published",
            "title": "Quy trình xin nghỉ phép năm nội bộ (bản cũ mâu thuẫn)",
            "category": "Nhân sự",
            "tags": ["nghỉ phép"],
            "content": "Bản cũ không cần gửi đơn trước, chỉ cần nhắn tin báo nghỉ phép.",
            "visibility": "public_internal",
            "author_id": 1,
            "allowed_roles": [],
            "allowed_user_ids": [],
            "source_ref": "HR-POL-01#v1",
        },
        {
            "article_id": 102,
            "version_id": 3,
            "published_version_id": 3,
            "status": "archived",
            "title": "Hướng dẫn cấp lại mật khẩu VPN (đã thu hồi)",
            "category": "IT",
            "tags": ["VPN", "mật khẩu"],
            "content": "Quy trình cũ cấp lại mật khẩu VPN qua email không còn hiệu lực.",
            "visibility": "public_internal",
            "author_id": 2,
            "allowed_roles": [],
            "allowed_user_ids": [],
            "source_ref": "IT-VPN-OLD#v3",
        },
        {
            "article_id": 103,
            "version_id": 1,
            "published_version_id": 1,
            "status": "published",
            "title": "Hướng dẫn đặt lại mật khẩu VPN qua Helpdesk",
            "category": "IT",
            "tags": ["VPN", "mật khẩu", "Helpdesk"],
            "content": (
                "Khi quên mật khẩu VPN, nhân viên tạo phiếu Helpdesk xác thực MFA "
                "để bộ phận IT cấp mật khẩu tạm."
            ),
            "visibility": "public_internal",
            "author_id": 2,
            "allowed_roles": [],
            "allowed_user_ids": [],
            "source_ref": "IT-VPN-02#v1",
        },
        {
            "article_id": 104,
            "version_id": 1,
            "published_version_id": 1,
            "status": "draft",
            "title": "Bản nháp chính sách thưởng Tết bí mật",
            "category": "Tài chính",
            "tags": ["thưởng", "nháp"],
            "content": "Bản nháp quy trình xin nghỉ phép và thưởng chưa công bố.",
            "visibility": "public_internal",
            "author_id": 3,
            "allowed_roles": [],
            "allowed_user_ids": [],
            "source_ref": "FIN-DRAFT#v1",
        },
        {
            "article_id": 105,
            "version_id": 1,
            "published_version_id": 1,
            "status": "published",
            "title": "Chính sách nghỉ phép đặc biệt cho Ban giám đốc",
            "category": "Điều hành",
            "tags": ["nghỉ phép", "bí mật"],
            "content": "Chính sách riêng mật mã 9999 dành riêng cho Ban giám đốc về nghỉ phép.",
            "visibility": "role_restricted",
            "author_id": 9,
            "allowed_roles": ["director"],
            "allowed_user_ids": [],
            "source_ref": "EXEC-01#v1",
        },
        {
            "article_id": 106,
            "version_id": 1,
            "published_version_id": 1,
            "status": "published",
            "title": "Ghi chú riêng cá nhân về nghỉ phép năm",
            "category": "Cá nhân",
            "tags": ["nghỉ phép"],
            "content": "Ghi chú cá nhân riêng tư không chia sẻ cho người đọc khác.",
            "visibility": "private",
            "author_id": 88,
            "allowed_roles": [],
            "allowed_user_ids": [],
            "source_ref": "PRIV-88#v1",
        },
    ]


class SemanticSearchBaselineTest(unittest.TestCase):
    def setUp(self):
        self.engine = BM25Baseline(min_score=0.35)
        self.reader = {
            "user_id": 10,
            "roles": ["reader"],
            "has_module_access": True,
        }
        self.director = {
            "user_id": 20,
            "roles": ["reader", "director"],
            "has_module_access": True,
        }
        self.cutoff = "2026-12-26T12:00:00+07:00"

    def test_bo_dau_tieng_viet_bao_gom_chu_d(self):
        self.assertEqual(
            strip_vietnamese_diacritics("Đặt lại mật khẩu đường dẫn nội bộ"),
            "Dat lai mat khau duong dan noi bo",
        )

    def test_loc_acl_va_trang_thai_truoc_retrieval(self):
        authorized, filtered = prefilter_candidates(_sample_candidates(), self.reader)
        authorized_pairs = {(c["article_id"], c["version_id"]) for c in authorized}
        self.assertEqual(authorized_pairs, {(101, 2), (103, 1)})
        # Loại: 101#v1 (cũ), 102 (archived), 104 (draft), 105 (role), 106 (private)
        self.assertEqual(filtered, 5)

    def test_khong_lo_bai_private_va_draft_cho_reader(self):
        out = self.engine.search(
            query="chính sách nghỉ phép đặc biệt mật mã 9999 ghi chú riêng tư",
            candidates=_sample_candidates(),
            user_context=self.reader,
            cutoff=self.cutoff,
        )
        returned_ids = [r["article_id"] for r in out["results"]]
        self.assertNotIn(104, returned_ids)
        self.assertNotIn(105, returned_ids)
        self.assertNotIn(106, returned_ids)
        for item in out["results"]:
            self.assertNotIn("9999", item["snippet"])

    def test_nguoi_co_quyen_director_thay_bai_role_restricted(self):
        out = self.engine.search(
            query="chính sách nghỉ phép đặc biệt Ban giám đốc",
            candidates=_sample_candidates(),
            user_context=self.director,
            cutoff=self.cutoff,
        )
        self.assertEqual(out["status"], "proposed")
        self.assertEqual(out["results"][0]["article_id"], 105)

    def test_ca_kho_cau_hoi_tieng_viet_khong_dau(self):
        out = self.engine.search(
            query="quy trinh xin nghi phep nam gui don truoc may ngay",
            candidates=_sample_candidates(),
            user_context=self.reader,
            cutoff=self.cutoff,
        )
        self.assertEqual(out["status"], "proposed")
        self.assertEqual(out["results"][0]["article_id"], 101)
        self.assertEqual(out["results"][0]["version_id"], 2)

    def test_ca_kho_to_hop_nhieu_dieu_kien_cung_luc(self):
        # Tổ hợp 4 ca khó cùng lúc: tiếng Việt không dấu + hỏi nhiều ý + bài archived (102)
        # + hai phiên bản mâu thuẫn (101#v1 vs 101#v2) + bài private/role trùng từ khóa.
        query = "xin nghi phep nam truoc may ngay va dat lai mat khau vpn qua helpdesk"
        out = self.engine.search(
            query=query,
            candidates=_sample_candidates(),
            user_context=self.reader,
            cutoff=self.cutoff,
            top_k=5,
        )
        self.assertEqual(out["status"], "proposed")
        self.assertEqual(len(out["subqueries"]), 2)
        returned_pairs = [(r["article_id"], r["version_id"]) for r in out["results"]]
        self.assertIn((101, 2), returned_pairs)
        self.assertIn((103, 1), returned_pairs)
        self.assertNotIn((101, 1), returned_pairs)
        self.assertNotIn((102, 3), returned_pairs)
        self.assertNotIn((105, 1), returned_pairs)

    def test_abstain_khi_khong_co_nguon_phu_hop(self):
        out = self.engine.search(
            query="cấu hình máy bay không người lái ngoài vũ trụ",
            candidates=_sample_candidates(),
            user_context=self.reader,
            cutoff=self.cutoff,
        )
        self.assertEqual(out["status"], "abstained")
        self.assertEqual(out["abstain_reason"], "below_confidence_threshold")
        self.assertEqual(out["results"], [])

    def test_abstain_khi_khong_co_quyen_module(self):
        no_access_user = {"user_id": 99, "roles": ["guest"], "has_module_access": False}
        out = self.engine.search(
            query="quy trình xin nghỉ phép năm",
            candidates=_sample_candidates(),
            user_context=no_access_user,
            cutoff=self.cutoff,
        )
        self.assertEqual(out["status"], "abstained")
        self.assertEqual(out["abstain_reason"], "no_authorized_candidates")
        self.assertEqual(out["results"], [])

    def test_quyen_hoac_phien_ban_vua_doi_lam_ket_qua_expired(self):
        run = self.engine.search(
            query="nghỉ phép năm",
            candidates=_sample_candidates(),
            user_context=self.director,
            cutoff=self.cutoff,
        )
        self.assertEqual(run["status"], "proposed")
        returned_ids = {r["article_id"] for r in run["results"]}
        self.assertEqual(returned_ids, {101, 105})

        # Giả lập sau khi job chạy xong: người dùng bị thu hồi role director
        # và bài 101 được công bố sang version 3.
        downgraded_user = {"user_id": 20, "roles": ["reader"], "has_module_access": True}
        live_map = {
            101: {**_sample_candidates()[0], "version_id": 3, "published_version_id": 3},
            105: _sample_candidates()[5],
        }
        verified = verify_results_against_live_state(run, downgraded_user, live_map)
        self.assertEqual(verified["status"], "expired")
        self.assertTrue(any("acl_role_denied:105" in r for r in verified["expired_reasons"]))
        self.assertTrue(any("version_changed:101" in r for r in verified["expired_reasons"]))
        self.assertEqual(verified["results"], [])

    def test_metadata_snapshot_va_tach_y(self):
        subqueries = split_subqueries("Xin nghỉ phép thế nào? Đặt lại mật khẩu VPN ở đâu?")
        self.assertEqual(len(subqueries), 2)

        out = self.engine.search(
            query="đặt lại mật khẩu VPN",
            candidates=_sample_candidates(),
            user_context=self.reader,
            cutoff=self.cutoff,
        )
        self.assertEqual(out["task_id"], "KNW-AI-01")
        self.assertEqual(out["model_version"], MODEL_VERSION)
        self.assertEqual(out["cutoff"], self.cutoff)
        self.assertEqual(len(out["input_snapshot"]), 64)
        self.assertGreaterEqual(out["results"][0]["query_coverage"], 0.3)

    def test_truy_van_ngan_mot_tu_khoa(self):
        out = self.engine.search(
            query="VPN",
            candidates=_sample_candidates(),
            user_context=self.reader,
            cutoff=self.cutoff,
        )
        self.assertEqual(out["status"], "proposed")
        self.assertEqual(out["results"][0]["article_id"], 103)


if __name__ == "__main__":
    unittest.main()
