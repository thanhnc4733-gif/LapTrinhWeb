"""Ca bổ sung cho KNW-AI-01. Chỉ sử dụng dữ liệu giả lập."""
import unittest

from bm25_baseline import duoc_xem, kiem_tra_lai_quyen, tim_kiem_bm25


class SearchRegressionTest(unittest.TestCase):
    def setUp(self):
        self.user = {"user_id": 10, "roles": ["reader"], "co_quyen_module": True}
        self.doc = {
            "article_id": 7, "version_id": 5, "published_version_id": 5,
            "visibility": "public_internal", "status": "published",
            "author_id": 20, "title": "Nghỉ phép", "content": "Đơn nghỉ phép",
        }

    def test_missing_user_and_author(self):
        doc = dict(self.doc, visibility="private")
        del doc["author_id"]
        self.assertFalse(duoc_xem(doc, {"co_quyen_module": True})[0])

    def test_invalid_module_flag(self):
        self.assertFalse(duoc_xem(self.doc, dict(self.user, co_quyen_module="false"))[0])

    def test_role_is_not_a_string_of_characters(self):
        doc = dict(self.doc, visibility="role_restricted", allowed_roles="director")
        self.assertFalse(duoc_xem(doc, dict(self.user, roles="reader"))[0])

    def test_null_roles(self):
        doc = dict(self.doc, visibility="role_restricted", allowed_roles=None)
        self.assertFalse(duoc_xem(doc, self.user)[0])

    def test_no_filtered_count_in_response(self):
        result = tim_kiem_bm25("nghỉ phép", [self.doc], self.user)
        self.assertNotIn("so_bai_bi_loai", result)

    def test_private_grant(self):
        doc = dict(self.doc, visibility="private", allowed_user_ids=[10])
        self.assertTrue(duoc_xem(doc, self.user)[0])

    def test_nullable_category(self):
        doc = dict(self.doc, category=None)
        result = tim_kiem_bm25("nghỉ phép", [doc], self.user)
        self.assertEqual(result["results"][0]["article_id"], 7)

    def test_nullable_tags(self):
        doc = dict(self.doc, tags=None)
        self.assertEqual(tim_kiem_bm25("nghỉ phép", [doc], self.user)["status"], "proposed")

    def test_null_content(self):
        doc = dict(self.doc, content=None)
        self.assertEqual(tim_kiem_bm25("nghỉ phép", [doc], self.user)["results"][0]["snippet"], "")

    def test_expired_discards_whole_snapshot(self):
        other = dict(self.doc, article_id=8)
        result = tim_kiem_bm25("nghỉ phép", [self.doc, other], self.user)
        self.assertEqual(len(result["results"]), 2)
        current = {7: self.doc, 8: dict(other, status="archived")}
        checked = kiem_tra_lai_quyen(result, self.user, current)
        self.assertEqual(checked["status"], "expired")
        self.assertEqual(checked["results"], [])

    def test_invalid_top_k(self):
        with self.assertRaises(ValueError):
            tim_kiem_bm25("nghỉ phép", [self.doc], self.user, top_k=-1)

    def test_mismatched_article_id(self):
        result = tim_kiem_bm25("nghỉ phép", [self.doc], self.user)
        current = {7: dict(self.doc, article_id=8)}
        checked = kiem_tra_lai_quyen(result, self.user, current)
        self.assertEqual(checked["status"], "expired")
        self.assertEqual(checked["results"], [])


if __name__ == "__main__":
    unittest.main()
