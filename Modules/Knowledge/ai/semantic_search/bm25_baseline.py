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


def duoc_xem(bai, nguoi_dung):
    """Kiểm tra bài đã công bố, đúng phiên bản mới nhất và người dùng có quyền xem."""
    if not nguoi_dung.get("co_quyen_module", False):
        return False, "khong_co_quyen_module"

    if bai.get("status") != "published":
        return False, "bai_chua_cong_bo"

    if bai.get("version_id") is None or bai.get("version_id") != bai.get("published_version_id"):
        return False, "sai_phien_ban"

    user_id = nguoi_dung.get("user_id")
    roles = set(nguoi_dung.get("roles", []))
    pham_vi = bai.get("visibility")
    tac_gia = bai.get("author_id")
    ds_user = set(bai.get("allowed_user_ids", []))
    ds_role = set(bai.get("allowed_roles", []))

    if pham_vi == "public_internal":
        return True, None
    if pham_vi == "role_restricted":
        if user_id == tac_gia or user_id in ds_user or bool(roles & ds_role):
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
    cac_y = tach_y_cau_hoi(cau_hoi)
    tu_cau_hoi = list(dict.fromkeys(tach_tu(cau_hoi, bo_tu_dung=True)))
    bai_hop_le, so_bi_loai = loc_bai_hop_le(danh_sach_bai, nguoi_dung)

    ket_qua_chung = {
        "model_version": "baseline-bm25-tuan1",
        "cac_y": cac_y,
        "so_bai_bi_loai": so_bi_loai,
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
        tu_tag = tach_tu(" ".join([bai.get("category", "")] + bai.get("tags", [])), bo_tu_dung=True)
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
            "snippet": bai.get("content", "")[:140],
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

    if not nguoi_dung_moi.get("co_quyen_module", False):
        return {**ket_qua, "status": "expired", "ly_do_het_han": ["mat_quyen_module"], "results": []}

    ly_do_het_han = []
    con_hop_le = []
    for item in ket_qua.get("results", []):
        article_id = item["article_id"]
        bai_moi = ds_bai_hien_tai.get(article_id)
        if not bai_moi:
            ly_do_het_han.append(f"khong_con_bai:{article_id}")
            continue
        if bai_moi.get("published_version_id") != item["version_id"]:
            ly_do_het_han.append(f"doi_phien_ban:{article_id}")
            continue
        ok, ly_do = duoc_xem(bai_moi, nguoi_dung_moi)
        if not ok:
            ly_do_het_han.append(f"{ly_do}:{article_id}")
            continue
        con_hop_le.append(item)

    if ly_do_het_han:
        return {**ket_qua, "status": "expired", "ly_do_het_han": ly_do_het_han, "results": con_hop_le}

    return dict(ket_qua)
