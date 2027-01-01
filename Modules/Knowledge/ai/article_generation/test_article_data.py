import unittest

from baseline_template import generate
from evaluate import evaluate
from finetune_data import to_example
from prepare import clean, split
from prompting import parse
from schema import validate


def record(kind="solution", answerable=True, quote="khởi động lại"):
    steps = [{"text": "Khởi động lại", "source_id": "n1", "quote": quote}] if answerable else []
    return {
        "case_id": "C1", "thread_id": "T1", "status": "closed_confirmed", "answerable": answerable,
        "notes": [{"id": "n1", "kind": kind, "text": "Lan khởi động lại máy, gọi 0901234567"}],
        "private_values": ["Lan"], "article": {"steps": steps},
    }


class ArticleDataTest(unittest.TestCase):
    def test_source_span(self):
        self.assertEqual(validate(record()), [])
        self.assertTrue(validate(record(quote="câu bịa ra")))
        self.assertTrue(validate(record(kind="tried_failed")))

    def test_che_thong_tin(self):
        result = clean(record())
        self.assertEqual(result["notes"][0]["text"], "[RIENG] khởi động lại máy, gọi [SDT]")
        self.assertNotIn("private_values", result)

    def test_mot_luong_chi_o_mot_tap(self):
        parts = split([{"thread_id": f"T{i % 5}"} for i in range(20)])
        self.assertEqual(sum(len({r["thread_id"] for r in p}) for p in parts.values()), 5)

    def test_baseline_va_cham_diem(self):
        records = [record(), {**record("tried_failed", False), "case_id": "C2"}]
        preds = [{"case_id": r["case_id"], "draft": generate(r)} for r in records]
        result = evaluate(records, preds)
        self.assertEqual((result["citation_rate"], result["abstain_rate"]), (1.0, 1.0))

    def test_cau_tra_loi_hong(self):
        self.assertIsNone(parse("không phải JSON"))
        self.assertEqual(evaluate([record()], [{"case_id": "C1", "draft": None}])["invalid_output"], 1)

    def test_du_lieu_finetune(self):
        self.assertEqual(to_example(clean(record()))["messages"][-1]["role"], "assistant")


if __name__ == "__main__":
    unittest.main()
