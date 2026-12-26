import math
import re
import unicodedata
from collections import Counter


# Bản nháp Baseline 1 (BM25) + lọc quyền/phiên bản cho tuần 1 (KNW-AI-01).
# Đây chỉ là tìm theo từ khóa để làm mốc so sánh, chưa phải model AI tự fine-tune.

TU_DUNG = {
    "la", "va", "cua", "cho", "voi", "tai", "khi", "nao", "co",
    "khong", "duoc", "trong", "nhu", "cac", "mot", "nhung", "de",
    "ve", "bi", "thi", "ra", "vao", "tu", "den",
}


def bo_dau(text):
    """Chuyển chữ thường và bỏ dấu tiếng Việt (kể cả chữ đ/Đ)."""
    if not text:
        return ""
    text = text.replace("đ", "d").replace("Đ", "D")
    text = unicodedata.normalize("NFD", text)
    text = "".join(c for c in text if unicodedata.category(c) != "Mn")
    return re.sub(r"\s+", " ", text.lower()).strip()


def tach_tu(text, bo_tu_dung=False):
    """Tách văn bản thành danh sách từ không dấu."""
    ds_tu = re.findall(r"[a-z0-9]+", bo_dau(text))
    if not bo_tu_dung:
        return ds_tu
    ket_qua = [w for w in ds_tu if w not in TU_DUNG]
    return ket_qua if ket_qua else ds_tu


def tach_y_cau_hoi(cau_hoi):
    """Tách câu hỏi có nhiều ý theo dấu chấm phẩy, dấu hỏi hoặc từ nối."""
    cau_hoi = cau_hoi.strip()
    if not cau_hoi:
        return []
    cac_phan = re.split(
        r"[;?\n]+|\b(?:và|va|đồng thời|dong thoi|cùng với|cung voi)\b",
        cau_hoi,
        flags=re.IGNORECASE,
    )
    cac_y = [p.strip(" ,.-") for p in cac_phan if len(tach_tu(p)) >= 2]
    return cac_y if len(cac_y) >= 2 else [cau_hoi]


def _id_hop_le(value):
    # ID trong JSON từ Laravel là số nguyên dương, không phải bool.
    return type(value) is int and value > 0


def _danh_sach_quyen(values, valid):
    return isinstance(values, list) and all(valid(v) for v in values)


def _ten_role(value):
    return isinstance(value, str) and bool(value.strip())


def duoc_xem(bai, nguoi_dung):
    """Lọc theo dữ liệu quyền do máy chủ cung cấp trước khi chấm điểm."""
    if not isinstance(nguoi_dung, dict) or nguoi_dung.get("co_quyen_module") is not True:
        return False, "khong_co_quyen_module"

    user_id = nguoi_dung.get("user_id")
    if not _id_hop_le(user_id):
        return False, "thieu_nguoi_dung"
    if not isinstance(bai, dict) or not _id_hop_le(bai.get("article_id")):
        return False, "sai_ma_bai"
    if bai.get("status") != "published":
        return False, "bai_chua_cong_bo"

    version = bai.get("version_id")
    published = bai.get("published_version_id")
    if not _id_hop_le(version) or not _id_hop_le(published) or version != published:
        return False, "sai_phien_ban"

    pham_vi = bai.get("visibility")
    tac_gia = bai.get("author_id")
    roles = nguoi_dung.get("roles", [])
    ds_user = bai.get("allowed_user_ids", [])
    ds_role = bai.get("allowed_roles", [])
    if (
        not _danh_sach_quyen(roles, _ten_role)
        or not _danh_sach_quyen(ds_role, _ten_role)
        or not _danh_sach_quyen(ds_user, _id_hop_le)
        or (tac_gia is not None and not _id_hop_le(tac_gia))
    ):
        return False, "sai_dinh_dang_quyen"

    if pham_vi == "public_internal":
        return True, None
    if pham_vi == "role_restricted":
        if user_id == tac_gia or user_id in ds_user or not set(roles).isdisjoint(ds_role):
            return True, None
        return False, "khong_du_role"
    if pham_vi == "private":
        if user_id == tac_gia or user_id in ds_user:
            return True, None
        return False, "bai_rieng_tu"

    return False, "khong_ro_quyen"


def loc_bai_hop_le(danh_sach_bai, nguoi_dung):
    """Lọc quyền và phiên bản trước khi chạy tìm kiếm để không lộ bài private/nháp."""
    hop_le = []
    bi_loai = 0
    for bai in danh_sach_bai:
        ok, _ = duoc_xem(bai, nguoi_dung)
        if ok:
            hop_le.append(bai)
        else:
            bi_loai += 1
    return hop_le, bi_loai


def tim_kiem_bm25(cau_hoi, danh_sach_bai, nguoi_dung, top_k=5, nguong=0.35):
    """Tìm kiếm cơ bản bằng BM25 trên tập bài đã lọc quyền."""
    if type(top_k) is not int or top_k < 1:
        raise ValueError("top_k phải là số nguyên dương")
    cac_y = tach_y_cau_hoi(cau_hoi)
    tu_cau_hoi = list(dict.fromkeys(tach_tu(cau_hoi, bo_tu_dung=True)))
    bai_hop_le, _ = loc_bai_hop_le(danh_sach_bai, nguoi_dung)

    ket_qua_chung = {
        "model_version": "baseline-bm25-tuan1",
        "cac_y": cac_y,
    }

    if not tu_cau_hoi:
        return {**ket_qua_chung, "status": "abstained", "ly_do": "cau_hoi_trong", "results": []}

    if not bai_hop_le:
        return {**ket_qua_chung, "status": "abstained", "ly_do": "khong_co_bai_hop_le", "results": []}

    # Chuẩn bị danh sách từ cho từng bài (ưu tiên tiêu đề x2)
    ds_token_bai = []
    tan_suat_bai = Counter()
    for bai in bai_hop_le:
        tu_tieu_de = tach_tu(bai.get("title", ""), bo_tu_dung=True)
        category = bai.get("category") or ""
        tags = bai.get("tags") or []
        if not isinstance(tags, list):
            tags = []
        labels = [t for t in [category, *tags] if isinstance(t, str) and t.strip()]
        tu_tag = tach_tu(" ".join(labels), bo_tu_dung=True)
        tu_noi_dung = tach_tu(bai.get("content", ""), bo_tu_dung=True)
        tokens = (tu_tieu_de * 2) + tu_tag + tu_noi_dung
        ds_token_bai.append(tokens)
        for tu in set(tokens):
            tan_suat_bai[tu] += 1

    tong_bai = len(bai_hop_le)
    do_dai_tb = sum(len(t) for t in ds_token_bai) / max(tong_bai, 1)
    k1, b = 1.5, 0.75
    tu_theo_y = [set(tach_tu(y, bo_tu_dung=True)) for y in cac_y]

    ds_ket_qua = []
    for bai, tokens in zip(bai_hop_le, ds_token_bai):
        if not tokens:
            continue
        dem_tu = Counter(tokens)
        diem = 0.0
        tu_khop = []

        for tu in tu_cau_hoi:
            tf = dem_tu.get(tu, 0)
            if tf == 0:
                continue
            tu_khop.append(tu)
            df = tan_suat_bai[tu]
            idf = math.log(1.0 + (tong_bai - df + 0.5) / (df + 0.5))
            mau_so = tf + k1 * (1.0 - b + b * (len(tokens) / max(do_dai_tb, 1.0)))
            diem += idf * ((tf * (k1 + 1.0)) / mau_so)

        # Kiểm tra độ phủ để tránh khớp nhầm 1 từ giống nhau (như "lái" và "lại")
        tap_khop = set(tu_khop)
        ty_le_khop = len(tap_khop) / max(len(tu_cau_hoi), 1)
        for nhom_tu in tu_theo_y:
            if nhom_tu:
                ty_le_y = len(nhom_tu & tap_khop) / len(nhom_tu)
                if ty_le_y > ty_le_khop:
                    ty_le_khop = ty_le_y

        so_tu_toi_thieu = 1 if len(tu_cau_hoi) == 1 else 2
        if len(tu_khop) < so_tu_toi_thieu or ty_le_khop < 0.3 or diem < nguong:
            continue

        ds_ket_qua.append({
            "article_id": bai["article_id"],
            "version_id": bai["version_id"],
            "title": bai.get("title", ""),
            "score": round(diem, 4),
            "matched_terms": tu_khop,
            "snippet": (bai.get("content") or "")[:140],
        })

    ds_ket_qua.sort(key=lambda x: (-x["score"], x["article_id"]))
    ds_ket_qua = ds_ket_qua[:top_k]

    if not ds_ket_qua:
        return {**ket_qua_chung, "status": "abstained", "ly_do": "khong_du_do_tin_cay", "results": []}

    return {**ket_qua_chung, "status": "proposed", "ly_do": None, "results": ds_ket_qua}


def kiem_tra_lai_quyen(ket_qua, nguoi_dung_moi, ds_bai_hien_tai):
    """Kiểm tra lại quyền và phiên bản trước khi trả kết quả (nếu đổi thì đánh dấu expired)."""
    if ket_qua.get("status") != "proposed":
        return dict(ket_qua)

    if not isinstance(nguoi_dung_moi, dict) or nguoi_dung_moi.get("co_quyen_module") is not True:
        return {**ket_qua, "status": "expired", "ly_do_het_han": ["mat_quyen_module"], "results": []}

    ly_do_het_han = []
    for item in ket_qua.get("results", []):
        article_id = item["article_id"]
        bai_moi = ds_bai_hien_tai.get(article_id)
        if not isinstance(bai_moi, dict) or bai_moi.get("article_id") != article_id:
            ly_do_het_han.append(f"khong_con_bai:{article_id}")
            continue
        if bai_moi.get("published_version_id") != item["version_id"]:
            ly_do_het_han.append(f"doi_phien_ban:{article_id}")
            continue
        ok, ly_do = duoc_xem(bai_moi, nguoi_dung_moi)
        if not ok:
            ly_do_het_han.append(f"{ly_do}:{article_id}")
            continue

    if ly_do_het_han:
        return {**ket_qua, "status": "expired", "ly_do_het_han": ly_do_het_han, "results": []}

    return dict(ket_qua)
