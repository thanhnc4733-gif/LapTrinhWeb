# KNW-AI-01 (KNW-FR-06, KNW-MF-06, KNW-AC-06): Kế hoạch thử nghiệm (nháp G0)

- **Người thực hiện:** Lê Quốc Vinh (`LeVinh` — MSSV `087207003988`)
- **Nhánh Git:** `feature/knowledge-ai-search`
- **Người review dự kiến:** Tuâns (ACL / taxonomy / search), Tranan (AI-02 / hợp đồng `AIRun` dùng chung), Nguyễn Công Thành (Leader) — *trạng thái: dự thảo Tuần 1, chờ review và duyệt cổng G0*.
- **Xác nhận tài liệu bắt buộc:** Đã đọc `Modules/Knowledge/REQUIREMENTS.md` (v2.0, mục 3–6 & 11–13), `CUSTOMIZATION_GUIDE.md`, `AI_REQUIREMENTS_STANDARD.md`, `Modules/Knowledge/Examples/README.md` và `Modules/Knowledge/Examples/ai_contract.json`.
- **Trạng thái hiện tại:** Bản thiết kế & khảo sát Tuần 1 (cổng G0). **Chưa có dataset thật, chưa train/fine-tune model và chưa nghiệm thu.**

---

## 1. Mục tiêu bài toán và truy vết yêu cầu

- **Truy vết:** `KNW-FR-06` → `KNW-MF-06` → `KNW-AC-06` và 10 yêu cầu `KNW-AI-01-RQ-01..10`.
- **Mục tiêu nghiệp vụ:** Khi người dùng đặt câu hỏi tại luồng tìm kiếm tri thức (`KNW-MF-03`), hệ thống chạy tác vụ AI nội bộ để tìm các bài/đoạn tri thức **đã công bố**, **đúng phiên bản hiện hành** và **thuộc phạm vi quyền của người hỏi**; trả về Top-k kèm giải thích khớp ý, đường mở đúng `article_id`/`version_id`, hoặc trả trạng thái **`abstained` (thiếu kết quả / không đủ căn cứ)** thay vì bịa nguồn.
- **Đầu vào (`KNW-AI-01-RQ-01`):**
  - Câu hỏi người dùng (`query`), thông tin phiên quyền người hỏi (`user_id`, `roles`, `access Knowledge`) tại thời điểm `cutoff`.
  - Tập ứng viên chỉ gồm các bài/đoạn ở trạng thái `published`, khớp `published_version_id` hiện hành, kèm `taxonomy` (danh mục, thẻ) và được lọc ACL tại server **trước khi retrieval**.
- **Nhãn chuẩn (`Target / Ground Truth`):**
  - Độ liên quan `question – article/chunk relevance` do người dùng nghiệp vụ / nhóm đánh giá theo rubric thống nhất, có nhãn `no-answer` khi không tồn tại bài phù hợp trong tập được cấp quyền.
  - Không suy nhãn từ output của model; tối thiểu 20% mẫu kiểm tra được 2 thành viên gán độc lập và báo cáo mức đồng thuận (`DATA-02`).
- **Đầu ra (`KNW-AI-01-RQ-04`):**
  - Top-k bài/đoạn, trích đoạn/lý do khớp ý, `article_id`, `version_id`, `source_ref`, `confidence/uncertainty`, `input_snapshot` (SHA-256), `cutoff`, `model_version`, `schema_version`, và trạng thái `proposed` hoặc `abstained`.

---

## 2. Khảo sát nguồn dữ liệu và tính khả thi (`DATA-01..04`)

- **Mức sàn đề bài (`KNW-AI-01-RQ-03`):**
  - Tối thiểu **500 contexts (câu hỏi độc lập)**, **2.000 candidates (bài/đoạn)**, **5.000 cặp có nhãn**, **100 contexts test** độc lập và **≥ 30% hard negatives** (ứng viên trùng từ khóa nhưng khác điều kiện/chính sách/phiên bản).
  - Bắt buộc có mẫu `no-match` (no-answer) và `cold-start`.
- **Hiện trạng dữ liệu tại Tuần 1:**
  - **Chưa có dataset thật và chưa có split hash.**
  - Repo hiện chỉ có `Modules/Knowledge/Examples/fixtures.json` (dữ liệu kiểm thử deterministic nhỏ) và bảng `knowledge_articles` mới khởi tạo ở PR #1 (`feature/knowledge-core`). Không sử dụng `fixtures.json` hay dữ liệu sinh ngẫu nhiên để thay thế tập train/test (`DATA-01`, `DATA-04`).
- **Phương án nguồn dữ liệu đề xuất để xin xác nhận tại G0:**
  1. **Nguồn A (ưu tiên):** Kho bài tri thức nội bộ chuẩn hóa theo domain ERP (quy trình vận hành, IT/Helpdesk, HR, chính sách nội bộ không chứa PII) kết hợp câu hỏi do cả 5 thành viên nhóm biên soạn & gán nhãn chéo (20–25% effort Tuần 1–3 theo kế hoạch nhóm).
  2. **Nguồn B (bổ trợ hợp pháp):** Bộ dữ liệu QA / passage retrieval tiếng Việt công khai có giấy phép mở phù hợp (ví dụ bộ tài liệu hướng dẫn/Wiki/FAQ tiếng Việt có license rõ ràng), được ánh xạ có giải thích sang cấu trúc `knowledge_articles` + `knowledge_article_versions` + `taxonomy` và lọc sạch PII (dùng module `redact.py` của Tranan nếu cần).
  3. **Trường hợp không đủ sàn 500 contexts / 5.000 cặp trong thời gian môn học:** Dừng tại cổng G0 để xin giảng viên xác nhận bằng văn bản ngoại lệ quy mô trước khi train (`DATA-04`), vẫn giữ đầy đủ độ khó ứng viên, ≥ 30% hard negatives và tập test độc lập.
- **Chiến lược chống rò rỉ (`DATA-03`):**
  - Chia **group split** theo tài liệu gốc / chủ đề nguồn / nhóm paraphrase theo tỷ lệ mặc định **70% train / 15% validation / 15% test** (đảm bảo tối thiểu 100 contexts test).
  - Cấm cùng bài viết, cùng phiên bản hoặc câu hỏi paraphrase cùng nguồn xuất hiện ở cả train và test.
  - Khóa tập test độc lập trước khi train; không tune ngưỡng hay chọn checkpoint trên tập test.

---

## 3. Độ khó bắt buộc (`KNW-AI-01-RQ-05`)

Phải xây dựng dữ liệu kiểm thử và kết quả mong đợi cho cả **5 nhóm ca khó** và **tổ hợp ≥ 2 điều kiện khó cùng xuất hiện**:

1. **Bài bị thu hồi / lưu trữ (`archived` / `revoked`):** bị loại hoàn toàn khỏi tập ứng viên hiện hành; không xuất hiện trong Top-k.
2. **Hai phiên bản mâu thuẫn:** chỉ truy xuất theo `published_version_id` hiện hành, không trả nội dung phiên bản cũ đã bị thay thế.
3. **Câu hỏi tiếng Việt không dấu:** người dùng gõ không dấu (ví dụ `"quy trinh xin nghi phep nam"`) vẫn khớp đúng bài tiếng Việt có dấu.
4. **Câu hỏi nhiều ý (multi-intent):** câu hỏi chứa 2–3 yêu cầu trong cùng lượt hỏi cần nhận diện và trả nguồn bao phủ đủ ý hoặc nêu rõ ý nào thiếu nguồn.
5. **Quyền (ACL) vừa thay đổi:** kiểm tra lại quyền ở cả 3 điểm *(tạo job → worker chạy → trước khi trả/áp kết quả)*; nếu quyền bị thu hồi hoặc bài đổi phiên bản thì đánh dấu kết quả cũ `expired`.

---

## 4. Thiết kế 2 Baseline, Mô hình tự huấn luyện và 2 Ablation (`EXP-01..03`)

Tất cả các phương pháp phải đánh giá trên **cùng split, cùng candidate pool đã lọc ACL/version và cùng ngân sách kiểm thử**:

- **Baseline 1 — BM25 (Lexical retrieval):**
  - Okapi BM25 có chuẩn hóa tiếng Việt (có dấu & không dấu), trọng số tiêu đề/taxonomy/nội dung và tầng lọc ACL + `published_version_id` trước retrieval.
  - Đã khởi tạo bản nền thuần Python tại `Modules/Knowledge/ai/semantic_search/bm25_baseline.py` kèm unit test để sẵn sàng đo chuẩn khi có dữ liệu G1.
- **Baseline 2 — Frozen Dense Retrieval (Backbone đóng băng chưa fine-tune):**
  - Dùng mô hình embedding đa ngữ nguồn mở chạy nội bộ, giữ nguyên trọng số đóng băng (dự kiến `BAAI/bge-m3` — đồng bộ với `Modules/AI/Config/rag.php` — hoặc `intfloat/multilingual-e5-small`), tính cosine similarity trên cùng candidate pool.
- **Mô hình đề xuất tự huấn luyện (`KNW-AI-01-RQ-02`):**
  - **Fine-tune Dual Encoder** có **hard negatives** (trùng từ khóa nhưng khác điều kiện/chính sách/phiên bản).
  - Phương án kỹ thuật phù hợp VRAM 6 GB:
    - Ưu tiên 1: Fine-tune `intfloat/multilingual-e5-small` (~118M tham số) bằng `MultipleNegativesRankingLoss` / `InfoNCE` với hard negatives (`fp16`, gradient checkpointing).
    - Ưu tiên 2 (dự phòng/so sánh): Fine-tune `BAAI/bge-m3` bằng **LoRA** (`rank ∈ {8, 16}`, `alpha = 2 * rank`) trên các lớp attention/projection để vừa ngân sách 6 GB VRAM.
  - **Không gian tuning & tái lập:**
    - Learning rate: `{2e-5, 5e-5}` (full small) hoặc `{1e-4, 2e-4}` (LoRA).
    - Epochs: tối đa `3–5`, chọn checkpoint tốt nhất theo `NDCG@5` trên tập validation.
    - Seeds cố định: **`42`, `123`, `2026`** (3 seeds theo `EXP-01`/`EXP-04`).
    - Xuất đầy đủ `prepare.py`, `train.py`, `evaluate.py`, `serve.py`, config, `checkpoint_sha256` và `AI_MODEL_CARD.md`.
- **Hai Ablation tối thiểu (`EXP-03`):**
  1. **Ablation 1 — Bỏ Hard Negatives:** fine-tune cùng backbone nhưng chỉ dùng random/in-batch negatives (chứng minh đóng góp của hard negatives trùng từ khác điều kiện).
  2. **Ablation 2 — Đóng băng Encoder / Bỏ ngữ cảnh Taxonomy & Version:** so sánh tắt phần tham số tự học (hoặc bỏ thông tin `category/tags/version` trong văn bản đầu vào) để chứng minh phần tự xây mang lại cải thiện thực chất.

---

## 5. Chỉ số đánh giá và ngưỡng mục tiêu G0 (`KNW-AI-01-RQ-07`, `EXP-04`)

> Các ngưỡng dưới đây là **yêu cầu đề bài ban đầu** cần khóa tại G0, **chưa phải kết quả đã đo**.

- **Metric chính:**
  - `NDCG@5 ≥ 0,65`
  - `Recall@5 ≥ 0,80`
  - Vượt **baseline mạnh nhất** ít nhất **+5 điểm phần trăm** (0,05) trên cùng candidate pool (phân biệt rõ full-catalog vs sampled-candidate).
- **Metric phụ & bằng chứng đánh giá:**
  - `MRR`, `no-match precision / recall` (đánh giá khả năng `abstain` đúng).
  - Báo cáo kết quả tổng thể và theo từng **slice khó** (không dấu, nhiều ý, hard negative, cold-start, phiên bản/ACL).
  - **Khoảng tin cậy 95% (bootstrap theo đơn vị query độc lập)** trên **3 seeds**.
  - Phân tích chi tiết **≥ 20 lỗi thực của model** (input ID, dự đoán, ground truth, nguyên nhân, hướng xử lý).
  - **≥ 30 ca kiểm thử tích hợp (`SYS-05`)** bao gồm happy path, thiếu dữ liệu, abstain, không quyền, đổi version/ACL, retry trùng, model down/timeout, từ chối gợi ý.

---

## 6. Khảo sát phần cứng, môi trường và ràng buộc chạy nội bộ (`LOCAL-01..03`)

### 6.1. Thông số máy thực tế (đo trực tiếp ngày 26/12/2026)

| Thành phần | Thông số đo thực tế | Ghi chú cho `KNW-AI-01` |
| --- | --- | --- |
| **CPU** | `Intel(R) Core(TM) 5 210H` (12 logical cores) | Đủ chạy tiền xử lý, BM25 và suy luận CPU dự phòng |
| **RAM** | `23,64 GB` (khả dụng ~14,4 GB) | Đủ tải dataset và chạy Docker/worker cục bộ |
| **GPU** | `NVIDIA GeForce RTX 3050 6GB Laptop GPU` (`6.144 MiB` VRAM, driver `621.47`) | Hỗ trợ CUDA; phù hợp fine-tune dual encoder nhỏ (`e5-small`) hoặc LoRA (`bge-m3`) với `fp16` + gradient checkpointing |
| **Hệ điều hành** | Windows 11 (`10.0.26300`) | Môi trường phát triển cá nhân |
| **Công cụ đã cài** | `Git 2.56.1`, `Python 3.12.10` (`numpy`, `scipy`, `scikit-learn`) | Chạy được ngay bộ baseline thuần Python và `unittest` |
| **Công cụ chưa cài** | `torch` (CUDA), `transformers`, `sentence-transformers`, `peft`, `Docker`, `PHP 8.3` | Cần cài đặt trong Tuần 2–3 để chạy Baseline 2, fine-tune GPU và tích hợp Laravel/Docker |

- **Ngân sách huấn luyện dự kiến:** ≤ 2–4 giờ / lần chạy trên RTX 3050 6 GB (`fp16`, batch nhỏ + gradient accumulation).

### 6.2. Ràng buộc chạy nội bộ (`LOCAL-01..03`)

- **Tuyệt đối không gọi API bên thứ ba** (OpenAI, Gemini, Cohere, hosted embedding/rerank/judge...) ở bất kỳ khâu nào (train, eval, infer, fallback).
- Model nền chỉ được tải một lần trong bước chuẩn bị có kiểm soát kèm license và SHA-256 checksum; không commit trọng số lớn hay dữ liệu riêng vào Git.
- Khi tích hợp Laravel (`SearchAIRunJob.php` + `SemanticSearchClient.php` → `serve.py` / Ollama / Qdrant nội bộ), áp dụng HTTP allowlist theo service/port nội bộ và chạy bằng chứng **tắt Internet (deny-egress)** ở G3/G4.

---

## 7. Phối hợp liên thành viên và câu hỏi mở G0 cần hỏi giảng viên

### 7.1. Điểm phụ thuộc trong nhóm

- **Nguyễn Công Thành (`feature/knowledge-core`):** Kế thừa bảng `knowledge_articles` hiện có (`author_id`, `parent_id`, `category_id`, `draft_version_id`, `published_version_id`, `status`); cần thống nhất thêm bảng `knowledge_article_versions` và `knowledge_ai_runs` / queue worker trong Tuần 2.
- **Trần An (`feature/knowledge-ai-generation`):** Đồng thiết kế hợp đồng `AIRun` dùng chung (`requested → queued → running → proposed/abstained/failed → accepted/rejected/expired`) và tái sử dụng `redact.py` nếu cần làm sạch dữ liệu đầu vào.
- **Tuấn (`feature/knowledge-search-taxonomy`):** Thống nhất hợp đồng truy vấn lọc ACL, danh mục, thẻ và chỉ mục candidate trước khi đưa vào `KNW-AI-01`, cùng kiểm tra lại quyền khi mở bài nguồn.
- **Lê Quốc Trường (`feature/knowledge-approval-version`):** Thống nhất quy tắc thay đổi `published_version_id` và trạng thái `archived` để làm mất hiệu lực (`expired`) kết quả AI cũ.

### 7.2. Danh sách câu hỏi mở cần chốt với giảng viên tại cổng G0

1. **Nguồn dữ liệu huấn luyện:** Giảng viên có cung cấp bộ dữ liệu mẫu/domain ERP chung cho nhóm không, hay nhóm được phép kết hợp bài tri thức tự biên soạn với tập QA/retrieval tiếng Việt công khai có giấy phép mở?
2. **Ngoại lệ quy mô dữ liệu (`DATA-04`):** Nếu không có dữ liệu doanh nghiệp thật đạt đủ sàn 500 contexts / 2.000 candidates / 5.000 cặp trong khung 8 tuần, giảng viên có phê duyệt quy mô điều chỉnh trước khi train (nhưng vẫn giữ ≥ 30% hard negatives và tập test độc lập) không?
3. **Phân quyền ACL chi tiết:** Phạm vi bài viết được phân quyền theo `role` (`Author / Reviewer / Reader`), theo đơn vị/phòng ban, hay theo danh sách người dùng cụ thể từng bài (`knowledge_article_permissions`)?
4. **Ngưỡng và backbone trong giới hạn phần cứng:** Với cấu hình GPU 6 GB VRAM (RTX 3050), giảng viên có đồng ý chọn backbone `intfloat/multilingual-e5-small` hoặc `BAAI/bge-m3` (LoRA) và giữ nguyên ngưỡng ban đầu `NDCG@5 ≥ 0,65`, `Recall@5 ≥ 0,80` không?
