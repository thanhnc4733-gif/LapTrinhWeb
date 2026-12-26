"""Nền tảng Baseline 1 (Okapi BM25) và tầng lọc quyền/phiên bản cho KNW-AI-01.

Truy vết: KNW-FR-06, KNW-MF-06, KNW-AC-06, KNW-AI-01-RQ-01..08.

GIỚI HẠN TRUNG THỰC (Tuần 1 / G0):
- Đây là Baseline 1 (lexical BM25) và tầng guardrail ACL/phiên bản chạy thuần Python
  (không cần thư viện ngoài, không gọi API bên thứ ba).
- ĐÂY KHÔNG PHẢI là mô hình AI tự huấn luyện theo KNW-AI-01-RQ-02.
- Không sử dụng kết quả trên dữ liệu mẫu unit test để thay thế đánh giá trên tập dữ liệu
  thật đạt G1/G2.
"""

from __future__ import annotations

import hashlib
import json
import math
import re
import unicodedata
from collections import Counter
from typing import Any

MODEL_VERSION = "baseline-bm25-v0.1-g0"
SCHEMA_VERSION = "knw-ai-01.v1-draft"

# Các dấu/từ nối phổ biến khi người dùng đặt câu hỏi nhiều ý (multi-intent).
_SUBQUERY_SPLIT_RE = re.compile(
    r"[;?\n]+|\b(?:và|va|đồng thời|dong thoi|cùng với|cung voi|ngoài ra|ngoai ra)\b",
    flags=re.IGNORECASE,
)

# Nhóm danh sách dừng rất ngắn để tránh tính nhầm từ nối là tín hiệu khớp chính.
_STOPWORDS = frozenset(
    {
        "la",
        "va",
        "cua",
        "cho",
        "voi",
        "tai",
        "khi",
        "nao",
        "the",
        "co",
        "khong",
        "duoc",
        "trong",
        "nhu",
        "cac",
        "mot",
        "nhung",
        "de",
        "ve",
        "bi",
        "thi",
        "ra",
        "vao",
        "tu",
        "den",
    }
)


def strip_vietnamese_diacritics(text: str) -> str:
    """Bỏ dấu tiếng Việt an toàn, bao gồm chuyển đổi riêng ký tự đ/Đ -> d/D."""
    if not text:
        return ""
    replaced = text.replace("đ", "d").replace("Đ", "D")
    decomposed = unicodedata.normalize("NFD", replaced)
    return "".join(ch for ch in decomposed if unicodedata.category(ch) != "Mn")


def normalize_text(text: str) -> str:
    """Chuẩn hóa chữ thường, bỏ dấu tiếng Việt và gom khoảng trắng."""
    no_diacritics = strip_vietnamese_diacritics(text).lower()
    return re.sub(r"\s+", " ", no_diacritics).strip()


def tokenize(text: str, drop_stopwords: bool = False) -> list[str]:
    """Tách token chữ/số không dấu phục vụ đối chiếu cả câu hỏi có dấu và không dấu."""
    tokens = re.findall(r"[a-z0-9]+", normalize_text(text))
    if not drop_stopwords:
        return tokens
    filtered = [tok for tok in tokens if tok not in _STOPWORDS]
    return filtered if filtered else tokens


def split_subqueries(query: str) -> list[str]:
    """Tách câu hỏi nhiều ý thành các ý con có nghĩa (tối thiểu 2 token/ý)."""
    cleaned = query.strip()
    if not cleaned:
        return []
    parts = [part.strip(" ,.-") for part in _SUBQUERY_SPLIT_RE.split(cleaned)]
    meaningful = [part for part in parts if len(tokenize(part)) >= 2]
    return meaningful if len(meaningful) >= 2 else [cleaned]


def is_candidate_authorized(
    candidate: dict[str, Any],
    user_context: dict[str, Any],
) -> tuple[bool, str | None]:
    """Kiểm tra trạng thái công bố, phiên bản hiện hành và ACL của ứng viên.

    Nguyên tắc fail-closed: thiếu trường hoặc giá trị không hợp lệ đều bị từ chối.
    """
    if not user_context.get("has_module_access", False):
        return False, "module_access_denied"

    status = candidate.get("status")
    if status != "published":
        return False, f"invalid_status:{status or 'missing'}"

    version_id = candidate.get("version_id")
    published_version_id = candidate.get("published_version_id")
    if version_id is None or published_version_id is None:
        return False, "missing_version_pointer"
    if version_id != published_version_id:
        return False, "stale_version"

    user_id = user_context.get("user_id")
    user_roles = set(user_context.get("roles") or [])
    visibility = candidate.get("visibility")
    author_id = candidate.get("author_id")
    allowed_user_ids = set(candidate.get("allowed_user_ids") or [])
    allowed_roles = set(candidate.get("allowed_roles") or [])

    if visibility == "public_internal":
        return True, None
    if visibility == "role_restricted":
        if (
            (user_id is not None and (user_id == author_id or user_id in allowed_user_ids))
            or bool(user_roles & allowed_roles)
        ):
            return True, None
        return False, "acl_role_denied"
    if visibility == "private":
        if user_id is not None and (user_id == author_id or user_id in allowed_user_ids):
            return True, None
        return False, "acl_private_denied"

    return False, f"unknown_visibility:{visibility}"


def prefilter_candidates(
    candidates: list[dict[str, Any]],
    user_context: dict[str, Any],
) -> tuple[list[dict[str, Any]], int]:
    """Lọc ACL, trạng thái công bố và phiên bản hiện hành TRƯỚC khi retrieval.

    Không trả về nội dung/tiêu đề của các bài bị loại để tránh rò rỉ thông tin.
    """
    authorized: list[dict[str, Any]] = []
    filtered_out = 0
    for candidate in candidates:
        ok, _ = is_candidate_authorized(candidate, user_context)
        if ok:
            authorized.append(candidate)
        else:
            filtered_out += 1
    return authorized, filtered_out


def compute_input_snapshot(
    query: str,
    user_context: dict[str, Any],
    authorized_candidates: list[dict[str, Any]],
    cutoff: str,
) -> str:
    """Tính mã băm SHA-256 cố định của input snapshot để truy vết AIRun."""
    payload = {
        "schema_version": SCHEMA_VERSION,
        "query": normalize_text(query),
        "cutoff": cutoff,
        "user_id": user_context.get("user_id"),
        "roles": sorted(str(r) for r in (user_context.get("roles") or [])),
        "candidates": sorted(
            [
                (
                    str(c.get("article_id")),
                    str(c.get("version_id")),
                    str(c.get("status")),
                )
                for c in authorized_candidates
            ]
        ),
    }
    raw = json.dumps(payload, sort_keys=True, ensure_ascii=False).encode("utf-8")
    return hashlib.sha256(raw).hexdigest()


def _build_snippet(content: str, matched_terms: list[str], max_len: int = 160) -> str:
    """Trích đoạn ngắn từ nội dung đã được cấp quyền để giải thích khớp ý."""
    compact = re.sub(r"\s+", " ", content).strip()
    if len(compact) <= max_len:
        return compact

    norm_compact = normalize_text(compact)
    best_pos = 0
    for term in matched_terms:
        pos = norm_compact.find(term)
        if pos != -1:
            best_pos = max(0, pos - 30)
            break

    snippet = compact[best_pos : best_pos + max_len].strip()
    if best_pos > 0:
        snippet = "..." + snippet
    if best_pos + max_len < len(compact):
        snippet = snippet + "..."
    return snippet


class BM25Baseline:
    """Baseline 1 (Okapi BM25) chạy nội bộ trên tập ứng viên đã qua lọc ACL/version."""

    def __init__(
        self,
        k1: float = 1.5,
        b: float = 0.75,
        min_score: float = 0.5,
        min_overlap_terms: int = 2,
        min_query_coverage: float = 0.3,
        title_weight: int = 2,
    ) -> None:
        self.k1 = k1
        self.b = b
        self.min_score = min_score
        self.min_overlap_terms = min_overlap_terms
        self.min_query_coverage = min_query_coverage
        self.title_weight = title_weight

    def _candidate_tokens(self, candidate: dict[str, Any]) -> list[str]:
        title_tokens = tokenize(str(candidate.get("title", "")), drop_stopwords=True)
        taxonomy_parts = [str(candidate.get("category", ""))] + [
            str(tag) for tag in (candidate.get("tags") or [])
        ]
        taxonomy_tokens = tokenize(" ".join(taxonomy_parts), drop_stopwords=True)
        content_tokens = tokenize(str(candidate.get("content", "")), drop_stopwords=True)
        return (title_tokens * self.title_weight) + taxonomy_tokens + content_tokens

    def search(
        self,
        query: str,
        candidates: list[dict[str, Any]],
        user_context: dict[str, Any],
        cutoff: str,
        top_k: int = 5,
    ) -> dict[str, Any]:
        """Thực hiện tìm kiếm Baseline 1 với pre-filter ACL/version và cơ chế abstain."""
        subqueries = split_subqueries(query)
        query_terms = tokenize(query, drop_stopwords=True)
        authorized, filtered_out_count = prefilter_candidates(candidates, user_context)
        snapshot = compute_input_snapshot(query, user_context, authorized, cutoff)

        base_response: dict[str, Any] = {
            "task_id": "KNW-AI-01",
            "model_version": MODEL_VERSION,
            "schema_version": SCHEMA_VERSION,
            "input_snapshot": snapshot,
            "cutoff": cutoff,
            "subqueries": subqueries,
            "filtered_out_count": filtered_out_count,
        }

        if not query_terms:
            return {
                **base_response,
                "status": "abstained",
                "abstain_reason": "empty_query",
                "results": [],
            }

        if not authorized:
            return {
                **base_response,
                "status": "abstained",
                "abstain_reason": "no_authorized_candidates",
                "results": [],
            }

        doc_tokens_list = [self._candidate_tokens(c) for c in authorized]
        doc_freqs: Counter[str] = Counter()
        doc_term_counts: list[Counter[str]] = []
        for tokens in doc_tokens_list:
            counts = Counter(tokens)
            doc_term_counts.append(counts)
            for term in counts:
                doc_freqs[term] += 1

        num_docs = len(authorized)
        avg_dl = sum(len(t) for t in doc_tokens_list) / max(num_docs, 1)
        unique_query_terms = list(dict.fromkeys(query_terms))
        subquery_term_sets = [set(tokenize(sq, drop_stopwords=True)) for sq in subqueries]

        scored: list[dict[str, Any]] = []
        for candidate, tokens, tf_map in zip(authorized, doc_tokens_list, doc_term_counts):
            dl = len(tokens)
            if dl == 0:
                continue

            score = 0.0
            matched_terms: list[str] = []
            for term in unique_query_terms:
                tf = tf_map.get(term, 0)
                if tf <= 0:
                    continue
                matched_terms.append(term)
                df = doc_freqs[term]
                # BM25+ / Lucene IDF không âm khi tập ứng viên nhỏ.
                idf = math.log(1.0 + (num_docs - df + 0.5) / (df + 0.5))
                denom = tf + self.k1 * (1.0 - self.b + self.b * (dl / max(avg_dl, 1.0)))
                score += idf * ((tf * (self.k1 + 1.0)) / denom)

            matched_set = set(matched_terms)
            overall_coverage = len(matched_set) / max(len(unique_query_terms), 1)
            subquery_coverages = [
                len(sq_terms & matched_set) / len(sq_terms)
                for sq_terms in subquery_term_sets
                if sq_terms
            ]
            best_coverage = max([overall_coverage] + subquery_coverages)
            required_overlap = min(self.min_overlap_terms, len(unique_query_terms))

            if (
                len(matched_terms) < required_overlap
                or best_coverage < self.min_query_coverage
                or score < self.min_score
            ):
                continue

            matched_subqueries = [
                sq
                for sq, sq_terms in zip(subqueries, subquery_term_sets)
                if sq_terms
                and len(sq_terms & matched_set) >= min(self.min_overlap_terms, len(sq_terms))
                and (len(sq_terms & matched_set) / len(sq_terms)) >= self.min_query_coverage
            ]

            scored.append(
                {
                    "article_id": candidate["article_id"],
                    "version_id": candidate["version_id"],
                    "title": candidate.get("title", ""),
                    "source_ref": candidate.get("source_ref"),
                    "score": round(score, 4),
                    "query_coverage": round(best_coverage, 4),
                    "matched_terms": matched_terms,
                    "matched_subqueries": matched_subqueries,
                    "snippet": _build_snippet(str(candidate.get("content", "")), matched_terms),
                }
            )

        scored.sort(key=lambda item: (-item["score"], str(item["article_id"])))
        top_results = scored[: max(top_k, 1)]

        if not top_results:
            return {
                **base_response,
                "status": "abstained",
                "abstain_reason": "below_confidence_threshold",
                "results": [],
            }

        # Chuẩn hóa điểm tương đối trong lượt chạy làm tín hiệu tham khảo (chưa calibrated).
        max_score = top_results[0]["score"]
        for item in top_results:
            item["relative_confidence"] = round(
                min(0.99, item["score"] / max(max_score + 1.0, 1.0)),
                4,
            )

        return {
            **base_response,
            "status": "proposed",
            "abstain_reason": None,
            "results": top_results,
        }


def verify_results_against_live_state(
    run_output: dict[str, Any],
    live_user_context: dict[str, Any],
    live_candidates_by_article_id: dict[Any, dict[str, Any]],
) -> dict[str, Any]:
    """Kiểm tra lại quyền và phiên bản nguồn trước khi trả/áp kết quả AIRun (SYS-02).

    Nếu người dùng mất quyền, bài bị thu hồi hoặc đã đổi published_version_id
    sau thời điểm tạo snapshot -> đánh dấu đề nghị là `expired`.
    """
    if run_output.get("status") != "proposed":
        return dict(run_output)

    if not live_user_context.get("has_module_access", False):
        return {
            **run_output,
            "status": "expired",
            "expired_reasons": ["module_access_revoked"],
            "results": [],
        }

    expired_reasons: list[str] = []
    valid_results: list[dict[str, Any]] = []

    for item in run_output.get("results", []):
        article_id = item.get("article_id")
        expected_version_id = item.get("version_id")
        live_article = live_candidates_by_article_id.get(article_id)

        if live_article is None:
            expired_reasons.append(f"article_missing:{article_id}")
            continue

        if live_article.get("published_version_id") != expected_version_id:
            expired_reasons.append(f"version_changed:{article_id}")
            continue

        ok, reason = is_candidate_authorized(live_article, live_user_context)
        if not ok:
            expired_reasons.append(f"{reason}:{article_id}")
            continue

        valid_results.append(item)

    if expired_reasons:
        return {
            **run_output,
            "status": "expired",
            "expired_reasons": expired_reasons,
            "results": valid_results,
        }

    return dict(run_output)
