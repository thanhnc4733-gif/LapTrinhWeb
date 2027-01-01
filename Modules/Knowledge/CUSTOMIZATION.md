# CUSTOMIZATION - KNOWLEDGE

## 1. Thông tin chung

- Tên phân hệ: Knowledge - Quản lý tri thức.
- Dự án: ERP.Core.
- Môn học: Lập trình Web.
- Nhóm trưởng: Nguyễn Công Thành.
- Số lượng thành viên: 5.
- Giai đoạn phát triển: Tuần 1.
- Ngày cập nhật: 26/12/2026.
- Phiên bản tài liệu: 1.0.
- Trạng thái: Đã xây dựng nền tảng ban đầu, chưa nghiệm thu toàn bộ nghiệp vụ.

### 1.1. Mục tiêu phân hệ

Phân hệ Knowledge được xây dựng nhằm hỗ trợ doanh nghiệp quản lý,
lưu trữ, tổ chức, tìm kiếm và chia sẻ tri thức nội bộ.

Các chức năng chính cần phát triển bao gồm:

- Soạn thảo và quản lý bài tri thức.
- Quản lý danh mục và thẻ từ khóa.
- Quản lý phiên bản bài viết.
- Gửi duyệt và phê duyệt bài viết.
- Công bố và lưu trữ bài viết.
- Tìm kiếm tri thức theo quyền truy cập.
- Ứng dụng AI trong tìm kiếm tri thức.
- Ứng dụng AI trong tạo đề xuất bài tri thức.
- Bảo vệ thông tin cá nhân và dữ liệu nhạy cảm.

### 1.2. Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| Backend | PHP 8.3, Laravel 13 |
| Frontend | Laravel Blade |
| Database phát triển | MySQL 8.0 |
| ORM | Laravel Eloquent |
| AI và xử lý dữ liệu | Python |
| Môi trường phát triển | Docker Desktop, Docker Compose |
| Công cụ lập trình | Visual Studio Code |
| Quản lý mã nguồn | Git, GitHub |

### 1.3. Tài liệu căn cứ

- [Yêu cầu phân hệ Knowledge](REQUIREMENTS.md)
- [Yêu cầu chung ERP.Core](../../REQUIREMENTS.md)
- [Hướng dẫn tùy chỉnh hệ thống](../../CUSTOMIZATION_GUIDE.md)
- [Tiêu chuẩn phát triển AI](../../AI_REQUIREMENTS_STANDARD.md)
- [Nguồn tài liệu tham khảo](../../REFERENCE_SOURCES.md)

---

## 2. Danh sách thành viên và phân công công việc

| STT | Thành viên | Vai trò | Công việc phụ trách |
|---|---|---|---|
| 1 | Nguyễn Công Thành | Nhóm trưởng | Knowledge Core, quản lý bài viết, tích hợp hệ thống |
| 2 | Lê Quốc Trường | Thành viên | Approval và Version Management |
| 3 | Tuấn | Thành viên | Search và Taxonomy |
| 4 | Lê Quốc Vinh | Thành viên | AI-01 - Semantic Search |
| 5 | Trần An | Thành viên | AI-02 - Article Generation và bảo vệ dữ liệu |

### 2.1. Phân chia nhánh Git

| Thành viên | Branch |
|---|---|
| Nguyễn Công Thành | `feature/knowledge-core` |
| Lê Quốc Trường | `feature/knowledge-approval-version` |
| Tuấn | `feature/knowledge-search-taxonomy` |
| Lê Quốc Vinh | `feature/knowledge-ai-search` |
| Trần An | `feature/knowledge-ai-generation` |

### 2.2. Quy trình quản lý mã nguồn

- Mỗi thành viên phát triển trên nhánh phụ trách trong repository nhóm.
- Thành viên thực hiện commit và push các thay đổi.
- Tạo Pull Request để nhóm trưởng kiểm tra.
- Nhóm trưởng review mã nguồn và kiểm thử chức năng.
- Xử lý lỗi và xung đột trước khi merge.
- Tích hợp các chức năng đã kiểm tra vào nhánh main.
- Nhóm trưởng chịu trách nhiệm tổng hợp và cập nhật repository giảng viên theo tiến độ.
- Không thực hiện force push làm thay đổi lịch sử của thành viên khác.

---

## 3. Phạm vi phát triển từng thành viên

### 3.1. KNW-CORE-01 - Nguyễn Công Thành

#### Thông tin yêu cầu

- FR: KNW-FR-01.
- MF: KNW-MF-01.
- AC: KNW-AC-01.
- Chức năng: Soạn thảo và quản lý bài tri thức.
- Branch: `feature/knowledge-core`.

#### Nội dung phụ trách

- Xây dựng nền tảng module Knowledge.
- Thiết kế cấu trúc lưu trữ bài tri thức.
- Xây dựng Model Article.
- Xây dựng ArticleController.
- Xây dựng giao diện danh sách bài viết.
- Quản lý quyền truy cập ban đầu.
- Kiểm tra và tích hợp mã nguồn của các thành viên.
- Kiểm tra tính tương thích với hệ thống ERP.Core.

#### Các file đã triển khai

- `Providers/ModuleServiceProvider.php`
- `Database/Migrations/2026_12_24_000001_create_knowledge_articles_table.php`
- `Models/Article.php`
- `Http/Controllers/ArticleController.php`
- `Resources/views/articles/index.blade.php`
- `Routes/web.php`
- `Tests/article_smoke.php`
- `CUSTOMIZATION.md`

#### Kết quả tuần 1

- Đã khởi tạo bảng knowledge_articles.
- Đã xây dựng Model Article.
- Đã xây dựng ArticleController.
- Đã đăng ký route và namespace cho Blade View.
- Đã xây dựng giao diện danh sách bài tri thức.
- Đã truy vấn bản nháp thuộc tài khoản đăng nhập.
- Đã hỗ trợ phân trang 15 bài viết.
- Đã kiểm tra hoạt động trên Docker và MySQL.
- Smoke test Model và Controller đạt yêu cầu thử nghiệm.
- Đã rollback dữ liệu kiểm thử.
- Đã tích hợp mã nguồn thông qua Pull Request #1.

#### Nội dung cần phát triển tiếp

- Chức năng tạo bài viết.
- Chức năng chỉnh sửa bài viết.
- Chức năng xem chi tiết bài viết.
- Chức năng lưu trữ bài viết.
- Quản lý nội dung và nguồn tham chiếu.
- Kiểm tra quyền truy cập cấp bản ghi.
- Kiểm tra vòng lặp trong cây bài viết.
- Làm sạch nội dung trước khi hiển thị.

---

### 3.2. KNW-APPROVAL-VERSION - Lê Quốc Trường

#### Thông tin yêu cầu

- FR: KNW-FR-02, KNW-FR-04.
- MF: KNW-MF-02, KNW-MF-04.
- AC: KNW-AC-02, KNW-AC-04.
- Chức năng: Quản lý phiên bản và phê duyệt bài tri thức.
- Branch: `feature/knowledge-approval-version`.

#### Nội dung phụ trách

- Thiết kế cơ sở dữ liệu quản lý phiên bản.
- Thiết kế cơ sở dữ liệu quản lý phê duyệt.
- Quản lý lịch sử chỉnh sửa bài viết.
- Quản lý trạng thái phiên bản.
- Kiểm soát quá trình gửi duyệt và công bố.
- Đảm bảo công bố đúng phiên bản đã được phê duyệt.
- Hỗ trợ đối chiếu và khôi phục phiên bản.

#### Các file đã triển khai

- `Database/Migrations/2026_12_26_000004_create_knowledge_article_versions_table.php`
- `Database/Migrations/2026_12_26_000005_create_knowledge_approvals_table.php`
- `Database/Migrations/2026_12_26_000006_guard_knowledge_version_links.php`
- `Models/ArticleVersion.php`
- `Models/Approval.php`
- `Models/Article.php`
- `Tests/approval_version_smoke.php`

#### Các bảng dữ liệu

- `knowledge_article_versions`
- `knowledge_approvals`

#### Kết quả tuần 1

- Đã xây dựng migration quản lý phiên bản.
- Đã xây dựng migration quản lý phê duyệt.
- Đã xây dựng Model ArticleVersion.
- Đã xây dựng Model Approval.
- Đã bổ sung quan hệ giữa Article, ArticleVersion và Approval.
- Đã bổ sung ràng buộc chống trùng số phiên bản.
- Đã bổ sung ràng buộc chống trùng mã yêu cầu theo người gửi.
- Đã ngăn liên kết phiên bản thuộc bài viết khác.
- Đã bổ sung ràng buộc phiên bản nháp và phiên bản công bố.
- Đã bổ sung ràng buộc phiên bản nguồn khi khôi phục.
- Đã kiểm tra migration trên MySQL local.
- Đã chạy thành công approval_version_smoke.php.
- Đã rollback dữ liệu kiểm thử.

#### Nội dung cần phát triển tiếp

- Gửi yêu cầu phê duyệt bài viết.
- Chấp nhận và từ chối bài viết.
- Ghi nhận lý do từ chối.
- Kiểm tra quyền người duyệt.
- Kiểm tra xung đột khi chỉnh sửa đồng thời.
- Phát hiện phiên bản thay đổi sau khi gửi duyệt.
- Công bố đúng phiên bản đã được duyệt.
- So sánh nội dung giữa các phiên bản.
- Khôi phục phiên bản bằng cách tạo revision mới.
- Ghi nhật ký hoạt động phê duyệt.

#### Chính sách cần xác nhận

- Vai trò được phép gửi duyệt.
- Vai trò được phép phê duyệt cuối cùng.
- Có cho phép tác giả tự duyệt hay không.
- Có áp dụng quy trình duyệt nhiều cấp hay không.
- Chu kỳ rà soát bài viết đã công bố.

---

### 3.3. KNW-SEARCH-TAXONOMY - Tuấn

#### Thông tin yêu cầu

- FR: KNW-FR-03, KNW-FR-05.
- MF: KNW-MF-03, KNW-MF-05.
- AC: KNW-AC-03, KNW-AC-05.
- Chức năng: Tìm kiếm, phân loại và tổ chức bài tri thức.
- Branch: `feature/knowledge-search-taxonomy`.

#### Nội dung phụ trách

- Quản lý danh mục bài viết.
- Quản lý danh mục cha và danh mục con.
- Quản lý thẻ từ khóa.
- Liên kết bài viết với danh mục.
- Liên kết bài viết với nhiều thẻ.
- Hỗ trợ tìm kiếm và lọc bài viết.
- Quản lý trạng thái hoạt động của danh mục và thẻ.

#### Các file đã triển khai

- `Database/Migrations/2026_12_26_000001_create_knowledge_categories_table.php`
- `Database/Migrations/2026_12_26_000002_create_knowledge_tags_table.php`
- `Database/Migrations/2026_12_26_000003_create_knowledge_article_tags_table.php`
- `Models/Category.php`
- `Models/Tag.php`
- `Models/Article.php`
- `Tests/taxonomy_smoke.php`

#### Các bảng dữ liệu

- `knowledge_categories`
- `knowledge_tags`
- `knowledge_article_tags`

#### Kết quả tuần 1

- Đã khởi tạo bảng danh mục.
- Đã khởi tạo bảng thẻ từ khóa.
- Đã khởi tạo bảng trung gian bài viết và thẻ.
- Đã xây dựng Model Category.
- Đã xây dựng Model Tag.
- Đã thiết lập quan hệ danh mục cha và con.
- Đã thiết lập quan hệ giữa Article và Category.
- Đã thiết lập quan hệ nhiều-nhiều giữa Article và Tag.
- Đã bổ sung cơ chế lọc danh mục đang hoạt động.
- Đã bổ sung cơ chế lọc danh mục gốc.
- Đã bổ sung ràng buộc chống trùng liên kết bài viết và thẻ.
- Đã xây dựng bộ 12 trường hợp kiểm thử taxonomy.
- Nhóm đã chạy kiểm thử và xác nhận kết quả đúng mong đợi.
- Đã tích hợp mã nguồn thông qua Pull Request #4.

#### Nội dung cần phát triển tiếp

- Giao diện quản lý danh mục.
- Giao diện quản lý thẻ từ khóa.
- Chức năng thêm, sửa và vô hiệu hóa danh mục.
- Chức năng thêm, sửa và vô hiệu hóa thẻ.
- Tìm kiếm bài viết theo tiêu đề và nội dung.
- Lọc bài viết theo danh mục và thẻ.
- Kiểm tra quyền trước khi trả về kết quả tìm kiếm.
- Quản lý liên kết giữa các bài tri thức.
- Kiểm tra vòng lặp danh mục.
- Xử lý bài viết đã lưu trữ và tham chiếu không còn hiệu lực.

---

### 3.4. KNW-AI-01 - Lê Quốc Vinh (LeVinh)

#### Thông tin yêu cầu

- FR: KNW-FR-06.
- MF: KNW-MF-06.
- AC: KNW-AC-06.
- Chức năng: Tìm tri thức theo câu hỏi có phiên bản và quyền.
- Branch: `feature/knowledge-ai-search`.
- Căn cứ: REQUIREMENTS.md mục 13.1 và AI_REQUIREMENTS_STANDARD.md.

#### Nội dung phụ trách

- Nghiên cứu tìm kiếm ngữ nghĩa.
- Xây dựng phương pháp tìm kiếm đối chứng BM25.
- Xử lý câu hỏi tiếng Việt.
- Lọc kết quả theo quyền truy cập.
- Kiểm tra phiên bản và hiệu lực nguồn.
- Chuẩn bị dữ liệu huấn luyện và đánh giá mô hình.
- Phát triển mô hình tìm kiếm do nhóm tự huấn luyện.

#### Các file đã triển khai

- `ai/semantic_search/experiment_protocol.md`
- `ai/semantic_search/bm25_baseline.py`
- `ai/semantic_search/test_bm25_baseline.py`
- `ai/semantic_search/README.md`
- `ai/semantic_search/.gitignore`

#### Kết quả tuần 1

- Đã xây dựng bản nháp kế hoạch thử nghiệm.
- Đã xây dựng phương pháp tìm kiếm BM25 ban đầu.
- Đã bổ sung xử lý tiếng Việt không dấu.
- Đã xây dựng cơ chế thử nghiệm lọc quyền truy cập.
- Đã kiểm tra trạng thái bài nháp và bài lưu trữ.
- Đã bổ sung xử lý trường hợp thiếu nguồn.
- Đã bổ sung xử lý trường hợp thay đổi quyền và phiên bản.
- Đã xây dựng bộ 8 trường hợp kiểm thử Python.
- Đã tích hợp mã nguồn thông qua Pull Request #3.

#### Các trường hợp kiểm thử hiện có

- Xử lý tiếng Việt không dấu.
- Loại bỏ bài nháp, bài lưu trữ và bài không có quyền.
- Kiểm tra người đọc không xem được bài riêng tư.
- Kiểm tra truy cập theo vai trò trên dữ liệu mẫu.
- Tìm kiếm với câu hỏi tiếng Việt không dấu.
- Xử lý nhiều điều kiện khó đồng thời.
- Từ chối trả kết quả khi không đủ nguồn.
- Đánh dấu kết quả hết hiệu lực khi quyền hoặc phiên bản thay đổi.

#### Nội dung cần phát triển tiếp

- Thu thập dữ liệu được phép sử dụng.
- Xây dựng dữ liệu câu hỏi và bài viết có nhãn.
- Xây dựng bộ dữ liệu huấn luyện, validation và test.
- Xây dựng phương pháp đối chứng Frozen Dense Retrieval.
- Huấn luyện mô hình tìm kiếm nội bộ.
- Đánh giá NDCG@5, Recall@5 và MRR.
- Đánh giá trường hợp không có kết quả phù hợp.
- Tích hợp mô hình vào Laravel và Queue.
- Kiểm tra quyền trên dữ liệu nghiệp vụ thực tế.

#### Trạng thái AI-01

Hiện tại đã xây dựng BM25 baseline và các kiểm thử ban đầu.
Chưa hoàn thành huấn luyện mô hình, chưa có checkpoint được
nghiệm thu và chưa hoàn thành tích hợp nghiệp vụ.

---

### 3.5. KNW-AI-02 - Trần An (Tranan)

#### Thông tin yêu cầu

- FR: KNW-FR-07.
- MF: KNW-MF-07.
- AC: KNW-AC-07.
- Chức năng: Tạo đề xuất bài tri thức từ hồ sơ đã giải quyết.
- Branch: `feature/knowledge-ai-generation`.
- Căn cứ: REQUIREMENTS.md mục 13.2 và AI_REQUIREMENTS_STANDARD.md.

#### Nội dung phụ trách

- Nghiên cứu tạo đề xuất bài tri thức bằng AI.
- Chuẩn bị dữ liệu từ các hồ sơ đã được giải quyết.
- Xử lý và chuẩn hóa dữ liệu đầu vào.
- Che thông tin cá nhân và dữ liệu nhạy cảm.
- Xây dựng phương pháp tạo bản nháp bài tri thức.
- Kiểm tra nguồn tham chiếu của nội dung được tạo.
- Phát triển mô hình tạo nội dung do nhóm tự huấn luyện.

#### Các file đã triển khai

- `ai/article_generation/experiment_protocol.md`
- `ai/article_generation/redact.py`
- `ai/article_generation/test_redact.py`
- `ai/article_generation/.gitignore`

#### Kết quả tuần 1

- Đã xây dựng bản nháp kế hoạch thử nghiệm.
- Đã xây dựng chức năng che thông tin cá nhân theo mẫu.
- Đã bổ sung thống kê các trường thông tin được che.
- Đã bổ sung kiểm tra hạn chế che nhầm dữ liệu.
- Đã bổ sung kiểm tra xử lý dữ liệu nhiều lần.
- Đã xây dựng bộ 14 trường hợp kiểm thử Python.
- Nhóm đã thực hiện kiểm thử chức năng che dữ liệu.
- Đã tích hợp mã nguồn thông qua Pull Request #2.

#### Các nhóm thông tin được xử lý

- Họ và tên.
- Địa chỉ email.
- Số điện thoại.
- Địa chỉ cá nhân.
- Căn cước công dân và thông tin giấy tờ.
- Địa chỉ IPv4 và IPv6.
- Tài khoản.
- Mật khẩu.
- Token xác thực.
- Mã khách hàng.
- Mã đơn hàng.

#### Nội dung cần phát triển tiếp

- Thu thập bộ dữ liệu hồ sơ đã giải quyết có nguồn hợp lệ.
- Xây dựng dữ liệu huấn luyện và nhãn.
- Kiểm tra quyền sử dụng dữ liệu nguồn.
- Đánh giá độ chính xác của chức năng che dữ liệu.
- Xây dựng phương pháp đối chứng tạo nội dung.
- Huấn luyện mô hình tạo bài tri thức.
- Tạo bản nháp có trích dẫn nguồn.
- Kiểm tra nội dung thiếu căn cứ hoặc sai nguồn.
- Tích hợp quy trình kiểm duyệt bởi con người.
- Tích hợp Laravel và Queue.

#### Trạng thái AI-02

Hiện tại đã xây dựng chức năng tiền xử lý và che thông tin
nhạy cảm theo mẫu. Chưa hoàn thành mô hình sinh bài tri thức.

Nội dung do AI đề xuất phải được kiểm tra và phê duyệt trước
khi công bố. AI không được tự động công bố bài viết.

---

## 4. Đối chiếu yêu cầu chức năng

| Mã FR | Mã MF | Mã AC | Chức năng | Người phụ trách |
|---|---|---|---|---|
| KNW-FR-01 | KNW-MF-01 | KNW-AC-01 | Soạn bài tri thức có cấu trúc | Nguyễn Công Thành |
| KNW-FR-02 | KNW-MF-02 | KNW-AC-02 | Rà soát và duyệt công bố bài | Lê Quốc Trường |
| KNW-FR-03 | KNW-MF-03 | KNW-AC-03 | Tìm và đọc tri thức nội bộ | Tuấn |
| KNW-FR-04 | KNW-MF-04 | KNW-AC-04 | Cập nhật và đối chiếu phiên bản | Lê Quốc Trường |
| KNW-FR-05 | KNW-MF-05 | KNW-AC-05 | Liên kết, phân loại và lưu trữ | Tuấn |
| KNW-FR-06 | KNW-MF-06 | KNW-AC-06 | Tìm kiếm tri thức bằng AI | Lê Quốc Vinh |
| KNW-FR-07 | KNW-MF-07 | KNW-AC-07 | Tạo đề xuất bài tri thức bằng AI | Trần An |

### 4.1. Tiêu chí nghiệm thu cần đáp ứng

| Mã AC | Tiêu chí |
|---|---|
| KNW-AC-01 | Người đọc thông thường không xem được bài nháp qua tìm kiếm hoặc URL trực tiếp. |
| KNW-AC-02 | Công bố đúng phiên bản được duyệt và truy vết được người quyết định. |
| KNW-AC-03 | Kết quả tìm kiếm không làm lộ nội dung bài nháp hoặc bài bị giới hạn quyền. |
| KNW-AC-04 | Giữ nguyên lịch sử phiên bản và nội dung của các phiên bản cũ. |
| KNW-AC-05 | Bài đã lưu trữ không được AI sử dụng làm hướng dẫn hiện hành. |
| KNW-AC-06 | Mô hình tìm kiếm đạt yêu cầu dữ liệu, huấn luyện, đánh giá và kiểm tra quyền. |
| KNW-AC-07 | Mô hình tạo bài đạt yêu cầu chất lượng, trích dẫn nguồn và bảo vệ dữ liệu cá nhân. |

Các tiêu chí trên là mục tiêu nghiệm thu của phân hệ.
Kết quả tuần 1 mới đáp ứng một phần nền tảng kỹ thuật.

---

## 5. Thiết kế cơ sở dữ liệu

### 5.1. Danh sách bảng dữ liệu

| STT | Tên bảng | Chức năng |
|---|---|---|
| 1 | knowledge_articles | Quản lý bài tri thức |
| 2 | knowledge_categories | Quản lý danh mục |
| 3 | knowledge_tags | Quản lý thẻ từ khóa |
| 4 | knowledge_article_tags | Liên kết bài viết và thẻ |
| 5 | knowledge_article_versions | Quản lý nội dung và phiên bản |
| 6 | knowledge_approvals | Quản lý yêu cầu phê duyệt |

### 5.2. Bảng knowledge_articles

| Thuộc tính | Ý nghĩa |
|---|---|
| id | Khóa chính |
| author_id | Người tạo bài viết |
| parent_id | Bài viết cha |
| category_id | Danh mục bài viết |
| draft_version_id | Phiên bản nháp hiện tại |
| published_version_id | Phiên bản đang công bố |
| status | Trạng thái bài viết |
| created_at | Thời gian tạo |
| updated_at | Thời gian cập nhật |

### 5.3. Bảng knowledge_categories

| Thuộc tính | Ý nghĩa |
|---|---|
| id | Khóa chính |
| parent_id | Danh mục cha |
| name | Tên danh mục |
| slug | Định danh duy nhất |
| description | Mô tả danh mục |
| is_active | Trạng thái hoạt động |
| created_at | Thời gian tạo |
| updated_at | Thời gian cập nhật |

### 5.4. Bảng knowledge_tags

| Thuộc tính | Ý nghĩa |
|---|---|
| id | Khóa chính |
| name | Tên thẻ duy nhất |
| slug | Định danh duy nhất |
| is_active | Trạng thái hoạt động |
| created_at | Thời gian tạo |
| updated_at | Thời gian cập nhật |

### 5.5. Bảng knowledge_article_tags

| Thuộc tính | Ý nghĩa |
|---|---|
| article_id | Khóa ngoại bài viết |
| tag_id | Khóa ngoại thẻ |
| created_at | Thời gian tạo liên kết |
| updated_at | Thời gian cập nhật |

Khóa chính kép gồm article_id và tag_id nhằm chống trùng liên kết.

### 5.6. Bảng knowledge_article_versions

| Thuộc tính | Ý nghĩa |
|---|---|
| id | Khóa chính |
| article_id | Bài viết gốc |
| version_number | Số thứ tự phiên bản |
| title | Tiêu đề bài viết |
| content | Nội dung bài viết |
| snapshot_hash | Mã băm nội dung phiên bản |
| change_reason | Lý do chỉnh sửa |
| restored_from_version_id | Phiên bản nguồn khi khôi phục |
| status | Trạng thái phiên bản |
| created_by | Người tạo phiên bản |
| published_at | Thời gian công bố |
| created_at | Thời gian tạo |
| updated_at | Thời gian cập nhật |

### 5.7. Bảng knowledge_approvals

| Thuộc tính | Ý nghĩa |
|---|---|
| id | Khóa chính |
| article_id | Bài viết được gửi duyệt |
| version_id | Phiên bản được gửi duyệt |
| submitted_by | Người gửi duyệt |
| reviewer_id | Người thực hiện phê duyệt |
| decision | Quyết định phê duyệt |
| comment | Góp ý hoặc lý do từ chối |
| idempotency_key | Mã chống gửi yêu cầu trùng |
| decided_at | Thời gian quyết định |
| created_at | Thời gian tạo |
| updated_at | Thời gian cập nhật |

### 5.8. Quan hệ dữ liệu

- Một User có thể tạo nhiều Article.
- Một Article có thể có nhiều Article con.
- Một Category có thể có nhiều Category con.
- Một Category có thể quản lý nhiều Article.
- Một Article có thể có nhiều Tag.
- Một Tag có thể được gắn với nhiều Article.
- Một Article có thể có nhiều ArticleVersion.
- Một Article có thể có nhiều Approval.
- Một ArticleVersion có thể có nhiều lượt trình duyệt.
- Một Approval phải thuộc đúng Article và ArticleVersion.
- Một Article có tối đa một phiên bản nháp hiện tại.
- Một Article có tối đa một phiên bản công bố hiện tại.

### 5.9. Ràng buộc toàn vẹn dữ liệu

- Không cho phép trùng số phiên bản trong cùng bài viết.
- Không cho phép trùng slug danh mục.
- Không cho phép trùng tên hoặc slug thẻ từ khóa.
- Không cho phép trùng liên kết bài viết và thẻ.
- Không cho phép trùng mã yêu cầu của cùng người gửi.
- Không cho phép mã yêu cầu phê duyệt có giá trị NULL.
- Không cho phép liên kết phiên bản nháp thuộc bài viết khác.
- Không cho phép liên kết phiên bản công bố thuộc bài viết khác.
- Không cho phép khôi phục từ phiên bản thuộc bài viết khác.
- Không cho phép gửi duyệt phiên bản thuộc bài viết khác.

Cần bổ sung kiểm tra tính hợp lệ của category_id, mã yêu cầu
rỗng và các quy tắc chuyển trạng thái tại tầng nghiệp vụ.

---

## 6. Quy tắc hoạt động của phân hệ

### 6.1. Quy trình bài viết dự kiến

1. Tác giả tạo bài viết.
2. Hệ thống lưu bài viết ở trạng thái nháp.
3. Tác giả bổ sung nội dung và nguồn tham chiếu.
4. Tác giả gửi phiên bản hiện tại để phê duyệt.
5. Người duyệt kiểm tra nội dung, nguồn và phạm vi quyền.
6. Người duyệt chấp nhận hoặc trả lại kèm góp ý.
7. Hệ thống công bố đúng phiên bản được chấp nhận.
8. Hệ thống cập nhật chỉ mục tìm kiếm theo quyền truy cập.
9. Người đọc được phép truy cập phiên bản đã công bố.

### 6.2. Trạng thái phiên bản dự kiến

| Trạng thái | Ý nghĩa |
|---|---|
| draft | Bản nháp |
| pending_review | Đang chờ phê duyệt |
| approved | Đã được chấp nhận |
| rejected | Bị từ chối |
| published | Đã công bố |
| superseded | Đã được thay thế |

### 6.3. Trạng thái yêu cầu phê duyệt dự kiến

| Trạng thái | Ý nghĩa |
|---|---|
| pending | Đang chờ xử lý |
| approved | Đã chấp nhận |
| rejected | Đã từ chối |
| cancelled | Đã hủy |

### 6.4. Quy tắc quản lý phiên bản

- Mỗi phiên bản có số thứ tự riêng trong cùng bài viết.
- Bản sửa chưa duyệt không thay thế bản đang công bố.
- Nội dung đã gửi duyệt phải được kiểm tra đúng phiên bản.
- Khi tác giả thay đổi nội dung sau khi gửi duyệt, cần trình bản mới.
- Khôi phục phiên bản cũ phải tạo ra phiên bản mới.
- Không chỉnh sửa âm thầm nội dung lịch sử.
- Không khôi phục các quyền truy cập đã bị thu hồi.
- Khi hai người sửa đồng thời phải phát hiện xung đột.
- Các thay đổi quan trọng phải có thông tin truy vết.

Các quy trình và trạng thái trên là định hướng triển khai.
Tuần 1 mới hoàn thành cấu trúc dữ liệu và một số ràng buộc.

---

## 7. Route và phân quyền

### 7.1. Danh sách route hiện tại

| Method | URL | Chức năng |
|---|---|---|
| GET | /modules/knowledge | Chuyển hướng đến trang thực hành |
| GET | /modules/knowledge/examples | Trang thực hành của giảng viên |
| GET | /modules/knowledge/articles | Danh sách bản nháp của người dùng |

### 7.2. Route quản lý bài viết

- Route name: `knowledge.articles.index`.
- Controller: `ArticleController@index`.
- View: `knowledge::articles.index`.
- Method: GET.
- Response: HTML.
- Query parameter: `page`.
- Số lượng bài trên mỗi trang: 15.
- Điều kiện lọc: Người tạo là tài khoản hiện tại và trạng thái draft.

### 7.3. Middleware

- `web`
- `auth`
- `can:access Knowledge`
- `module.active:Knowledge`

### 7.4. Các trường hợp cần kiểm tra

| Trường hợp | Kết quả mong đợi |
|---|---|
| Chưa đăng nhập | Chuyển đến trang đăng nhập |
| Không có quyền truy cập Knowledge | HTTP 403 |
| Module bị vô hiệu hóa | HTTP 404 |
| Người dùng có quyền hợp lệ | Hiển thị giao diện |
| Người dùng truy cập bản nháp trái quyền | Từ chối truy cập |
| Phiên bản đã thay đổi trong quá trình xử lý | Phát hiện xung đột |

Phân quyền cấp bản ghi đầy đủ và phạm vi doanh nghiệp
vẫn cần tiếp tục triển khai.

---

## 8. Quy định bảo mật và phạm vi tùy chỉnh

### 8.1. Bảo mật dữ liệu

- Kiểm tra quyền truy cập tại phía máy chủ.
- Không tin tưởng thông tin chủ sở hữu do client gửi lên.
- Không làm lộ bản nháp cho người dùng không có quyền.
- Không đưa thông tin cá nhân thật vào dữ liệu kiểm thử công khai.
- Không lưu mật khẩu, token hoặc thông tin nhạy cảm trong mã nguồn.
- Không commit file .env lên GitHub.
- Kiểm tra và làm sạch nội dung trước khi hiển thị.
- Kiểm tra lại quyền và hiệu lực của nguồn tham chiếu.
- Ghi nhật ký đối với các hành động nghiệp vụ quan trọng.

### 8.2. Phạm vi thay đổi

- Chỉ phát triển trong thư mục Modules/Knowledge.
- Giữ nguyên chức năng Examples của giảng viên.
- Không thay đổi nghiệp vụ của các phân hệ khác.
- Không chỉnh sửa mã nguồn lõi khi chưa được thống nhất.
- Không thay đổi cấu hình Docker dùng chung trong đợt này.
- Không bổ sung dependency dùng chung trong đợt này.
- Không sử dụng bảng training_* làm bảng dữ liệu nghiệp vụ.
- Sử dụng bảng users có sẵn của ERP.Core.
- Các bảng riêng của Knowledge sử dụng tiền tố knowledge_.

### 8.3. Quy định phát triển AI

- Không sử dụng API AI bên thứ ba để thay thế phần huấn luyện.
- Mô hình phải được nhóm tự xây dựng hoặc tinh chỉnh theo yêu cầu.
- Huấn luyện, đánh giá và suy luận trong môi trường nội bộ.
- Dữ liệu phải có nguồn và quyền sử dụng hợp lệ.
- Không đưa dữ liệu cá nhân chưa được xử lý vào mô hình.
- Kết quả AI phải có nguồn tham chiếu phù hợp.
- Kết quả thiếu căn cứ phải được cảnh báo hoặc từ chối.
- Kết quả AI không được tự động công bố.
- Khi nguồn hoặc quyền thay đổi, kết quả cũ phải được kiểm tra lại.
- Phải có baseline, checkpoint, cấu hình và kết quả đánh giá.
- Tác vụ AI dài phải được xử lý qua Queue khi tích hợp.
- Job phải có timeout, retry và cơ chế chống xử lý trùng.

---

## 9. Kiểm thử

### 9.1. Tổng hợp kiểm thử tuần 1

| STT | File kiểm thử | Nội dung | Trạng thái |
|---|---|---|---|
| 1 | article_smoke.php | Model Article và Controller | Đã đạt trên local |
| 2 | taxonomy_smoke.php | Danh mục, thẻ và quan hệ dữ liệu | Nhóm xác nhận đạt |
| 3 | approval_version_smoke.php | Phiên bản, phê duyệt và toàn vẹn dữ liệu | Đã đạt trên local |
| 4 | test_bm25_baseline.py | Tìm kiếm BM25 và lọc quyền | Đã xây dựng 8 ca kiểm thử |
| 5 | test_redact.py | Che thông tin cá nhân | Đã xây dựng 14 ca kiểm thử và chạy thử |

### 9.2. Kiểm thử phiên bản và phê duyệt

| Mã | Nội dung kiểm thử | Kết quả mong đợi |
|---|---|---|
| TC01 | Tạo nhiều phiên bản trong cùng bài viết | Thành công |
| TC02 | Tạo trùng số phiên bản | Bị chặn |
| TC03 | Tạo phiên bản cùng số ở hai bài khác nhau | Thành công |
| TC04 | Liên kết bản nháp và bản công bố hợp lệ | Thành công |
| TC05 | Tạo yêu cầu phê duyệt hợp lệ | Thành công |
| TC06 | Gửi trùng mã yêu cầu của cùng người gửi | Bị chặn |
| TC07 | Mã yêu cầu có giá trị NULL | Bị chặn |
| TC08 | Gửi duyệt phiên bản thuộc bài khác | Bị chặn |
| TC09 | Gán bản nháp thuộc bài khác | Bị chặn |
| TC10 | Gán bản công bố thuộc bài khác | Bị chặn |
| TC11 | Khôi phục phiên bản thuộc bài khác | Bị chặn |
| TC12 | Khôi phục từ phiên bản không tồn tại | Bị chặn |
| TC13 | Tạo phiên bản mới từ phiên bản cũ hợp lệ | Thành công |
| TC14 | Rollback dữ liệu kiểm thử | Thành công |

### 9.3. Kiểm thử chức năng Examples của giảng viên

#### Kịch bản 1 - Nguồn hợp lệ

- Nguồn tham chiếu: POLICY-A.
- Version: 2.
- Current version: 2.
- Published: true.
- Kết quả thực tế: Đạt kiểm tra mẫu.

#### Kịch bản 2 - Nguồn đã lỗi thời

- Nguồn tham chiếu: POLICY-A.
- Version: 1.
- Current version: 2.
- Published: true.
- Kết quả thực tế: Cần xem lại.
- Hệ thống phát hiện nguồn tham chiếu không còn đúng phiên bản.

Hai kịch bản trên thuộc vùng thực hành của giảng viên.
Kết quả không thay thế nghiệm thu chức năng nghiệp vụ của nhóm.

---

## 10. Hướng dẫn triển khai và chạy kiểm thử

### 10.1. Khởi động Docker

Chạy tại thư mục gốc của dự án.

```bash
docker compose --profile mysql up -d
```

### 10.2. Kiểm tra trạng thái Docker

```bash
docker compose --profile mysql ps
```

### 10.3. Kiểm tra migration Knowledge

```bash
docker compose --profile mysql exec app php artisan migrate:status --path=Modules/Knowledge/Database/Migrations
```

### 10.4. Xem trước migration

```bash
docker compose --profile mysql exec app php artisan migrate --path=Modules/Knowledge/Database/Migrations --pretend
```

### 10.5. Chạy migration Knowledge

Chỉ thực hiện trên database phát triển sau khi kiểm tra SQL
và sao lưu dữ liệu cần giữ.

```bash
docker compose --profile mysql exec app php artisan migrate --path=Modules/Knowledge/Database/Migrations
```

### 10.6. Kiểm thử Article

```bash
docker compose --profile mysql exec app php Modules/Knowledge/Tests/article_smoke.php
```

### 10.7. Kiểm thử Taxonomy

```bash
docker compose --profile mysql exec app php Modules/Knowledge/Tests/taxonomy_smoke.php
```

### 10.8. Kiểm thử Approval và Version

```bash
docker compose --profile mysql exec app php Modules/Knowledge/Tests/approval_version_smoke.php
```

### 10.9. Kiểm thử AI-01

```bash
python -B -m unittest discover -s Modules/Knowledge/ai/semantic_search -p "test_bm25_baseline.py" -v
```

### 10.10. Kiểm thử AI-02

```bash
python -B -m unittest discover -s Modules/Knowledge/ai/article_generation -p "test_redact.py" -v
```

### 10.11. Địa chỉ truy cập trên môi trường local

| Chức năng | URL |
|---|---|
| Trang chủ ERP.Core | http://localhost:8080 |
| Trang thực hành Knowledge | http://localhost:8080/modules/knowledge/examples |
| Trang quản lý bài tri thức | http://localhost:8080/modules/knowledge/articles |

---

## 11. Phương án nâng cấp và phục hồi dữ liệu

- Kiểm tra trạng thái migration trước khi nâng cấp.
- Sao lưu dữ liệu quan trọng trước khi thay đổi cấu trúc bảng.
- Không chỉnh sửa migration đã chạy trên môi trường dùng chung.
- Sử dụng migration mới để bổ sung hoặc thay đổi ràng buộc.
- Chạy migration theo đúng thứ tự phụ thuộc.
- Kiểm tra dữ liệu cũ trước khi bổ sung khóa ngoại.
- Đối soát dữ liệu nếu phát hiện liên kết không hợp lệ.
- Không tự động xóa dữ liệu cũ khi phát hiện lỗi.
- Không sử dụng migrate:fresh trên database dùng chung.
- Không sử dụng docker compose down -v khi cần bảo toàn dữ liệu.

Migration 000006 bổ sung ràng buộc sau khi các bảng phiên bản
và phê duyệt đã tồn tại.

Khi cần hoàn tác migration 000006, phải kiểm tra thứ tự migration
và bản sao lưu trước khi thực hiện phương thức down() tương ứng.

Các smoke test PHP sử dụng transaction để hoàn tác dữ liệu thử nghiệm.
Cấu trúc bảng sau migration vẫn được giữ nguyên.

Database hiện đã được kiểm tra trên MySQL local.
Khả năng tương thích với PostgreSQL và SQL Server cần được
kiểm thử trong các giai đoạn tiếp theo.

---

## 12. Lịch sử phát triển tuần 1

| PR | Nội dung | Người phụ trách | Trạng thái tại thời điểm cập nhật |
|---|---|---|---|
| #1 | Khởi tạo nền tảng quản lý bài tri thức | Nguyễn Công Thành | Đã merge |
| #2 | AI Generation và che thông tin cá nhân | Trần An | Đã merge |
| #3 | AI Search và BM25 baseline | Lê Quốc Vinh | Đã merge |
| #4 | Quản lý danh mục và thẻ từ khóa | Tuấn | Đã merge |
| #5 | Quản lý phiên bản và phê duyệt | Lê Quốc Trường | Đã kiểm thử local, chờ tích hợp |

### 12.1. Các commit tiêu biểu

| Commit | Nội dung |
|---|---|
| `0b4fa8e` | Khởi tạo nền tảng quản lý bài tri thức |
| `7c43bff` | Bổ sung xử lý che thông tin cá nhân |
| `86f1508` | Bổ sung kiểm tra quyền, phiên bản và dữ liệu thiếu cho BM25 |
| `906f9b8` | Khởi tạo migration và model phiên bản, phê duyệt |
| `da127a1` | Đồng bộ main vào nhánh quản lý phiên bản |
| `452edca` | Bổ sung ràng buộc toàn vẹn dữ liệu và smoke test phê duyệt |

### 12.2. Pull Request của nhóm

- [PR #1 - Knowledge Core](https://github.com/thanhnc4733-gif/LapTrinhWeb/pull/1)
- [PR #2 - AI Generation](https://github.com/thanhnc4733-gif/LapTrinhWeb/pull/2)
- [PR #3 - AI Search](https://github.com/thanhnc4733-gif/LapTrinhWeb/pull/3)
- [PR #4 - Search Taxonomy](https://github.com/thanhnc4733-gif/LapTrinhWeb/pull/4)
- [PR #5 - Approval Version](https://github.com/thanhnc4733-gif/LapTrinhWeb/pull/5)

Nhóm trưởng phụ trách review, bổ sung các bản sửa cần thiết,
kiểm thử và tích hợp mã nguồn của các thành viên.

Lịch sử commit trên GitHub ghi nhận người trực tiếp thực hiện
từng thay đổi.

---

## 13. Kế hoạch phát triển tiếp theo

| Tuần | Nội dung dự kiến |
|---|---|
| Tuần 1 | Phân tích yêu cầu, khởi tạo module, database, model và AI baseline |
| Tuần 2 | Hoàn thiện cấu trúc dữ liệu, CRUD bài viết, danh mục, thẻ và phân quyền |
| Tuần 3 | Xây dựng quy trình gửi duyệt, từ chối, phê duyệt và công bố |
| Tuần 4 | Quản lý lịch sử phiên bản, so sánh, khôi phục và tìm kiếm |
| Tuần 5 | Phát triển, huấn luyện và đánh giá mô hình AI-01 và AI-02 |
| Tuần 6 | Tích hợp AI, Laravel, Queue và giao diện nghiệp vụ |
| Tuần 7 | Kiểm thử tích hợp, bảo mật, hiệu năng và xử lý lỗi |
| Tuần 8 | Hoàn thiện sản phẩm, báo cáo, tài liệu và chuẩn bị demo |

Tiến độ AI phụ thuộc vào việc hoàn thành dữ liệu, quyền sử dụng,
nhãn, tiêu chí đánh giá và các điều kiện G0 theo yêu cầu giảng viên.

---

## 14. Phần mềm và tài liệu tham khảo

### 14.1. Odoo 18 - Knowledge

- Nguồn: https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html
- Tham khảo cách tổ chức bài tri thức, quản lý nội dung và chia sẻ.
- Chính sách phê duyệt cụ thể cần được xác nhận theo yêu cầu ERP.Core.

### 14.2. OpenSearch - Neural Search

- Nguồn: https://docs.opensearch.org/latest/search-plugins/neural-search/
- Tham khảo chức năng tìm kiếm ngữ nghĩa phục vụ KNW-AI-01.

### 14.3. Odoo 19 - AI Agents

- Nguồn: https://www.odoo.com/documentation/19.0/applications/productivity/ai/agents.html
- Tham khảo hành vi khai thác tri thức bằng AI.

### 14.4. Microsoft Dynamics 365 Customer Service

- Nguồn: https://learn.microsoft.com/en-us/dynamics365/customer-service/administer/enable-copilot-suggest-knowledge-from-cases
- Tham khảo chức năng đề xuất bài tri thức từ hồ sơ đã giải quyết.
- Nội dung đề xuất cần được con người kiểm tra trước khi công bố.

---

## 15. Tổng kết tuần 1

Nhóm Knowledge đã hoàn thành các công việc nền tảng sau:

- Đã phân chia nhiệm vụ cho 5 thành viên.
- Đã thiết lập quy trình quản lý mã nguồn bằng GitHub.
- Đã xây dựng nền tảng module Knowledge.
- Đã xây dựng giao diện danh sách bài tri thức ban đầu.
- Đã xây dựng 6 bảng dữ liệu nghiệp vụ.
- Đã xây dựng 7 migration.
- Đã xây dựng các Model và quan hệ dữ liệu cơ bản.
- Đã xây dựng nền tảng quản lý phiên bản và phê duyệt.
- Đã xây dựng nền tảng quản lý danh mục và thẻ.
- Đã xây dựng BM25 baseline cho AI-01.
- Đã xây dựng chức năng che thông tin cá nhân cho AI-02.
- Đã xây dựng các bài kiểm thử ban đầu.
- Đã kiểm tra hoạt động trên Docker và MySQL local.
- Đã giữ nguyên vùng thực hành Examples của giảng viên.
- Các thay đổi trong giai đoạn này nằm trong phạm vi module Knowledge.

Nhóm tiếp tục phát triển các chức năng nghiệp vụ, phân quyền,
quản lý phiên bản, tìm kiếm và hai mô hình AI theo yêu cầu
của giảng viên trong những tuần tiếp theo.

---

**Nhóm thực hiện:** Knowledge

**Nhóm trưởng:** Nguyễn Công Thành

**Ngày cập nhật:** 26/12/2026

**Phiên bản tài liệu:** 1.0

**Trạng thái:** Hoàn thành nền tảng tuần 1, tiếp tục phát triển.

## Tuần 2 · Bản nháp cá nhân (KNW-MF-01)

- KNW-FR-01 / KNW-RQ-CORE-01. Soạn bài gốc, chọn danh mục hoạt động, dùng Markdown, xem trước, lưu và sửa. Tham khảo [Odoo 18 Knowledge](https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html).
- Cần cả access Knowledge và knowledge.articles.write. Super admin dùng Gate hiện có. Không cấp quyền tự động. Giới hạn bài chưa công bố do chính tài khoản tạo. Chưa mở quyền đóng góp theo từng chủ đề hay doanh nghiệp. Danh mục đang hoạt động được coi là dùng chung trong bản thử.
- Tạo v1, sửa sinh phiên bản mới, ghi lý do và sự kiện trong cùng transaction. Mã UUID của biểu mẫu chống lưu trùng theo tài khoản. Mã cũ với dữ liệu khác hoặc sửa từ phiên bản cũ trả 409. Nếu có yêu cầu đang chờ duyệt thì chặn sửa. Khi tích hợp, luồng gửi duyệt cũng cần khóa cùng dòng bài và kiểm tra lại draft_version_id.
- Migration bổ sung 2026_12_29_000001_create_knowledge_draft_events_table.php chạy sau các migration tuần 1. Bảng ghi sự kiện tham chiếu phiên bản và tác giả, giữ mã danh mục tại thời điểm lưu. Mã băm snapshot dùng JSON của [category_id, title, content] theo thứ tự. Không dùng mã này làm chứng cứ phê duyệt.
- Chạy trên Docker MySQL cục bộ bằng lệnh docker compose --profile mysql exec -T app php Modules/Knowledge/Tests/draft_workflow_smoke.php sau migration. Dữ liệu thử được rollback. Kiểm tra thêm hai phiên đăng nhập trên trình duyệt, tab cũ, tải lại trang và danh sách theo tác giả.
- Chưa nghiệm thu đầy đủ KNW-AC-01. Cần thử tìm kiếm sau tích hợp, quyền chủ đề, cây bài, nguồn có kiểm tra quyền và tệp riêng tư. Hiện chỉ hiển thị nhãn liên kết và ảnh. Chưa gửi duyệt, công bố hay gọi AI từ trang này.

## Bước 12 · Nguồn của bản nháp và tệp riêng tư

- KNW-FR-01 / KNW-MF-01 / KNW-AC-01 / KNW-RQ-CORE-01. Căn cứ mục 6 và 12 trong REQUIREMENTS.md của Knowledge, tham khảo [Odoo 18 Knowledge](https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html).
- Phạm vi thử nghiệm trên nhánh nhóm, MySQL 8 local. Người có quyền soạn chỉ thao tác trên bản nháp của mình. Kiểm tra quyền tại máy chủ mỗi lần tải. Tệp phiên bản cũ không tải được bằng URL của phiên bản mới.
- Migration 2026_12_29_000002_create_knowledge_version_sources.php tạo knowledge_draft_files và knowledge_version_sources. Khóa ngoại ghép đảm bảo đúng bài. Tệp nhỏ lưu một lần dưới dạng Base64 trong DB riêng của module, không tạo URL công khai. Base64 không mã hóa bảo mật. Tệp được giữ theo lịch sử phiên bản. Không sửa dữ liệu cũ. Bản cũ không có bản ghi nguồn sẽ hiện nhắc bổ sung.
- Xem trước ở tab mới không ghi DB. Lưu nguồn, tệp, bản nháp, hash và sự kiện trong cùng giao dịch. Khi sửa chỉ gỡ liên kết ở phiên bản mới. Không có job nền. Đối với phiên bản có nguồn, hash bổ sung URL, tên và SHA-256 của tệp theo thứ tự. Phiên bản không nguồn giữ định dạng hash cũ.
- Giới hạn kỹ thuật thử nghiệm là 10 URL HTTPS, mỗi dòng một URL, tối đa 3 PDF/TXT, 512 KiB mỗi tệp. Chỉ kiểm tra định dạng URL, không tự truy cập website ngoài. Không nhập URL chứa token. Không có trình quét virus, chỉ dùng tệp mẫu tin cậy. Không đưa tệp lên tìm kiếm hoặc AI.
- Chưa chốt chính sách loại bài buộc có nguồn. Tạm nhắc khi danh sách trống, không chặn lưu nháp. Chưa nối quyền hệ thống Documents, duyệt và công bố. Cần thống nhất với nhóm trước khi dùng ở môi trường chung.
- Kiểm thử tại máy phát triển bằng php Modules/Knowledge/Tests/draft_workflow_smoke.php trong container app. Dữ liệu thử được rollback. Đối chiếu thêm hai phiên đăng nhập và hai tab, tải tệp, gỡ tệp, kiểm tra URL cũ. Không ghi nhận đạt cho tới khi có kết quả trên máy thực.
- Nâng cấp sau 8 migration trước. Sao lưu trước khi dùng ngoài local. Khi cần phục hồi, quay về code trước bước này và giữ bảng để bảo toàn lịch sử. Chỉ chạy down khi đã sao lưu và xác nhận được phép bỏ dữ liệu nguồn. Khôi phục dữ liệu bằng bản sao lưu phù hợp.


---

# TỔNG KẾT TIẾN ĐỘ TUẦN 2 – KNOWLEDGE

## 1. Thông tin triển khai

- Thành viên thực hiện: Nguyễn Công Thành
- Vai trò: Nhóm trưởng
- Ngày cập nhật: 29/12/2026
- Branch: feature/knowledge-draft-workflow
- Phân hệ: Knowledge
- Phạm vi: Quản lý bản nháp và nguồn tham khảo.
- Môi trường: Laravel 13, PHP 8.3, MySQL 8.0, Docker.

## 2. Truy vết yêu cầu

| Mã yêu cầu | Nội dung | Tiến độ |
|---|---|---|
| KNW-FR-01 | Soạn bài tri thức có cấu trúc | Đã triển khai phần chính |
| KNW-MF-01 | Quản lý bản nháp và nguồn tham khảo | Đã triển khai phần chính |
| KNW-AC-01 | Ngăn người đọc truy cập bản nháp | Đạt kiểm thử URL, chờ tích hợp tìm kiếm |
| KNW-RQ-CORE-01 | Phiên bản, nội dung và nguồn | Đang hoàn thiện |

## 3. Chức năng đã triển khai

### 3.1. Quản lý bài viết

- Tạo bản nháp.
- Xem danh sách bản nháp cá nhân.
- Xem chi tiết bài viết.
- Chỉnh sửa bản nháp.
- Lựa chọn danh mục đang hoạt động.
- Ghi nhận tác giả và lý do chỉnh sửa.

### 3.2. Soạn thảo Markdown

- Hỗ trợ tiêu đề, danh sách, bảng và ví dụ.
- Xem trước nội dung.
- Xử lý HTML đầu vào.
- Không tự động tải ảnh hoặc kích hoạt liên kết trong Markdown.
- Xem trước không ghi dữ liệu nghiệp vụ.

### 3.3. Quản lý phiên bản

- Tự động tạo phiên bản đầu tiên.
- Tăng số phiên bản khi chỉnh sửa.
- Giữ nguyên dữ liệu phiên bản cũ.
- Kiểm tra phiên bản trước khi lưu.
- Chặn chỉnh sửa khi bài đang chờ duyệt.
- Sử dụng transaction để bảo đảm tính nhất quán.

### 3.4. Xử lý xung đột và chống lưu trùng

- Sử dụng UUID làm mã yêu cầu.
- Kiểm tra payload_hash.
- Chống tạo trùng bài viết và phiên bản.
- Phát hiện chỉnh sửa đồng thời.
- Trả HTTP 409 khi xảy ra xung đột.
- Hiển thị thông báo tiếng Việt.
- Giữ nội dung chưa lưu trên giao diện.
- Hỗ trợ sao chép nội dung và mở phiên bản mới nhất.

### 3.5. Nguồn tham khảo và tệp đính kèm

- Hỗ trợ nhiều nguồn tham khảo HTTPS.
- Kiểm tra định dạng và liên kết trùng.
- Hỗ trợ tệp PDF và TXT.
- Kiểm tra định dạng và dung lượng tệp.
- Lưu nguồn theo từng phiên bản.
- Kiểm tra quyền tải tài liệu tại máy chủ.
- Cảnh báo khi chưa có nguồn.
- Giữ lịch sử nguồn khi gỡ tệp khỏi phiên bản mới.

Giới hạn thử nghiệm hiện tại:

- Tối đa 10 liên kết.
- Tối đa 3 tệp trên mỗi phiên bản.
- Tối đa 512 KiB mỗi tệp.
- Chưa tích hợp trình quét virus.
- Chưa tích hợp quyền của phân hệ Documents.

## 4. Cơ sở dữ liệu

Bổ sung 2 migration và 3 bảng dữ liệu.

| Bảng | Chức năng |
|---|---|
| knowledge_draft_events | Nhật ký thao tác và chống lưu trùng |
| knowledge_draft_files | Lưu trữ nội dung tệp riêng tư |
| knowledge_version_sources | Quản lý nguồn theo phiên bản |

Tổng số migration Knowledge đã chạy trên máy phát triển: 9/9.

Không chỉnh sửa migration cũ hoặc cấu trúc bảng của phân hệ khác.

## 5. Phân quyền và bảo mật

- Sử dụng tài khoản và hệ thống phân quyền của ERP.Core.
- Kiểm tra quyền access Knowledge.
- Kiểm tra quyền knowledge.articles.write.
- Kiểm tra quyền sở hữu bản nháp.
- Kiểm tra quyền trước khi tải tài liệu.
- Không cấp quyền Super Admin cho tài khoản kiểm thử.
- Không đưa mật khẩu hoặc dữ liệu xác thực lên Git.

## 6. Kết quả kiểm thử

| STT | Kịch bản | Kết quả |
|---|---|---|
| 01 | Tạo bản nháp phiên bản 1 | PASS |
| 02 | Xem trước Markdown | PASS |
| 03 | Chỉnh sửa và tăng phiên bản | PASS |
| 04 | Giữ nguyên phiên bản cũ | PASS |
| 05 | Chống lưu trùng | PASS |
| 06 | Xung đột giữa hai tab | PASS |
| 07 | Hiển thị giao diện HTTP 409 | PASS |
| 08 | Chặn truy cập trái quyền qua URL bản nháp | PASS |
| 09 | Kiểm tra danh mục không hoạt động | PASS |
| 10 | Chặn chỉnh sửa khi đang chờ duyệt | PASS |
| 11 | Đính kèm tài liệu | PASS |
| 12 | Kiểm tra liên kết không hợp lệ | PASS |
| 13 | Kiểm tra tệp vượt dung lượng | PASS |
| 14 | Giữ lịch sử nguồn theo phiên bản | PASS |
| 15 | Kiểm thử tự động quyền tải tệp | PASS |

Kết quả trên được ghi nhận trong môi trường phát triển
cục bộ bằng kiểm thử tự động và kiểm thử giao diện.

### Minh chứng thực tế

- Bài viết thử nghiệm ID 14.
- Phiên bản đã kiểm tra: 1 đến 4.
- Xung đột khi chỉnh sửa đồng thời trả HTTP 409.
- Tài khoản Tester truy cập URL bản nháp trả HTTP 403.
- Dữ liệu thử nghiệm tự động được rollback sau kiểm tra.

## 7. Hướng dẫn kiểm thử

Kiểm tra migration:

    docker compose --profile mysql exec app php artisan migrate:status --path=Modules/Knowledge/Database/Migrations

Kiểm tra route:

    docker compose --profile mysql exec app php artisan route:list --path=modules/knowledge/articles

Chạy smoke test trên môi trường local:

    docker compose --profile mysql exec -T app php Modules/Knowledge/Tests/draft_workflow_smoke.php

Kết quả mong đợi:

    SOURCES SMOKE OK
    DRAFT SMOKE OK

Đường dẫn giao diện:

    http://localhost:8080/modules/knowledge/articles

## 8. Công việc tiếp theo

- Hoàn thiện cây bài viết và kiểm tra vòng lặp.
- Tích hợp danh mục và thẻ.
- Tích hợp quy trình gửi duyệt, từ chối và công bố.
- Tích hợp lịch sử và khôi phục phiên bản.
- Kiểm tra quyền nguồn tài liệu liên phân hệ.
- Tích hợp tìm kiếm có kiểm soát quyền.
- Review KNW-AI-01 và KNW-AI-02.
- Tiếp tục thực hiện yêu cầu tự xây dựng hai model AI.

## 9. Phạm vi ảnh hưởng

- Thay đổi source code trong Modules/Knowledge.
- Không chỉnh sửa source code lõi ERP.Core.
- Không chỉnh sửa source code của phân hệ khác.
- Không thay đổi cấu hình Docker dùng chung.
- Không tự động cấp quyền cho tài khoản khác.
- Chưa triển khai lên môi trường chung của giảng viên.

## 10. Trạng thái

Đã hoàn thành phần quản lý bản nháp cá nhân,
phiên bản cơ bản, xử lý xung đột và nguồn tham khảo
trong phạm vi triển khai hiện tại của Nguyễn Công Thành.

Các chức năng tích hợp và yêu cầu chưa hoàn thiện
tiếp tục được theo dõi trong những giai đoạn tiếp theo.

## Tuần 2 — rà soát PR #7 (KNW-MF-02, KNW-MF-04)

- Giữ một layout cho bản nháp. Thêm đường vào hàng chờ và lịch sử của tác giả. Bản bị từ chối có thể chỉnh sửa thành phiên bản mới mà vẫn giữ góp ý của người duyệt.
- Hủy cần lý do. Duyệt và công bố so khớp snapshot của nội dung, danh mục và nguồn. Nếu mã bị thiếu hoặc cũ, mở lại yêu cầu. Bản cũ không có mã hợp lệ cần hủy và lưu phiên bản mới.
- Khôi phục kiểm tra cả mã nháp và mã công bố. Tác giả sửa nháp sau công bố vẫn giữ nguyên bản đang phục vụ. Danh mục dùng chung ở cấp bài nên tạm khóa đổi danh mục khi đã công bố.
- Chạy draft_workflow_smoke.php và approval_version_workflow_smoke.php trên MySQL local. Kiểm tra giao diện với tác giả, người duyệt và người công bố riêng. Không tự cấp quyền cho tài khoản.
- Phần này chưa triển khai chỉ mục tìm kiếm, quyền Documents hoặc lịch công bố tự động.
