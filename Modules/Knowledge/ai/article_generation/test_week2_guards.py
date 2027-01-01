import json
import tempfile
import unittest
from pathlib import Path

from baseline_template import generate
from evaluate import evaluate
from prepare import clean, main, split
from prompting import parse
from schema import validate


def case(i=1):
    return {"case_id": f"C{i}", "thread_id": f"T{i}", "status": "closed_confirmed",
            "publication_allowed": True, "reviewed": True, "answerable": True,
            "notes": [{"id": "n1", "kind": "solution", "text": f"Lan sửa mục {i}"}],
            "private_values": ["Lan"],
            "article": {"steps": [{"text": "Sửa", "source_id": "n1", "quote": "sửa"}]}}


class GuardTest(unittest.TestCase):
    def test_bad_types(self):
        for item in (None, [], {}, dict(case(), notes=[None]), dict(case(), answerable="false"),
                     dict(case(), article={}), dict(case(), private_values=[" "]),
                     dict(case(), case_id="ten@example.com"), dict(case(), notes=[{"kind": []}])):
            self.assertTrue(validate(item))

    def test_unknown_fields(self):
        self.assertTrue(validate(dict(case(), internal_id="Lan")))

    def test_no_empty_span_or_step(self):
        for key in ("quote", "text", "source_id"):
            r = case()
            r["article"]["steps"][0][key] = " "
            self.assertTrue(validate(r))

    def test_permissions_before_writing(self):
        with tempfile.TemporaryDirectory() as tmp:
            source, out = Path(tmp) / "in.jsonl", Path(tmp) / "out"
            for name in ("publication_allowed", "reviewed"):
                for val in (None, False, "true"):
                    r = case()
                    r[name] = val
                    if val is None:
                        del r[name]
                    source.write_text("\n".join(map(json.dumps, [r, case(2), case(3)])), encoding="utf8")
                    with self.assertRaises(SystemExit):
                        main(source, out)
                    self.assertFalse(out.exists())

    def test_normalize_and_mask(self):
        r = case()
        r["private_values"] = ["Hà Lan"]
        r["notes"][0]["text"] = "Ha\u0300   Lan sửa xong"
        self.assertEqual(clean(r)["notes"][0]["text"], "[RIENG] sửa xong")

    def test_transitive_split(self):
        rows = [case(i) for i in range(9)]
        rows[1]["variant_of"] = "C0"
        rows[2]["document_id"] = rows[1]["document_id"] = "doc"
        rows[3]["thread_id"] = rows[2]["thread_id"]
        rows[4]["notes"] = rows[3]["notes"]
        parts = split(rows)
        self.assertEqual(parts, split(rows[::-1]))
        self.assertTrue(all(parts.values()))
        self.assertEqual(sum(len(p) for p in parts.values()), 9)
        self.assertEqual(sum(any(r in rows[:5] for r in p) for p in parts.values()), 1)

    def test_bad_generation(self):
        for d in (None, {}, {"steps": [{}]}, {"steps": [7]}, {"steps": "bad"}):
            self.assertIsNone(parse(json.dumps(d)))
            self.assertEqual(evaluate([case()], [{"case_id": "C1", "draft": d}])["invalid_output"], 1)

    def test_generated_contact(self):
        d = generate(clean(case()))
        self.assertEqual(parse(json.dumps(d)), d)
        d["problem"] = "Gửi đến lan@example.com"
        self.assertIsNone(parse(json.dumps(d)))

    def test_prediction_ids(self):
        p = {"case_id": "C1", "draft": generate(clean(case()))}
        for preds in ([p, p], [dict(p, case_id="other")]):
            with self.assertRaises(ValueError):
                evaluate([case()], preds)
        self.assertEqual(evaluate([case()], [])["invalid_output"], 1)

    def test_reject_wrong_source(self):
        d = generate(clean(case()))
        d["steps"][0]["source_id"] = "wrong"
        self.assertEqual(evaluate([case()], [{"case_id": "C1", "draft": d}])["citation_rate"], 0)
