# TV5 · TSH-AI-02 · Biên bản rà soát trước G0–G1

- **Cập nhật:** 27/12/2026
- **Phụ trách:** TV5 — Võ Hoàng Hải Yến
- **Rà soát chéo (Tuần 1 / G0):** TV3 — Phan Trần Vi Vi
- **Kiểm tra chéo & chấm đôi (AI-01/AI-02):** TV4 — Nguyễn Tường Văn
- **Phạm vi yêu cầu:** `TSH-FR-07 → TSH-MF-07 → TSH-AC-07` (Sinh mô tả công việc khách hàng từ log có nguồn)
- **Kho dữ liệu thô nội bộ (ngoài Git):** `D:\HK5 2026-2027\Lập trình web\DuLieu_AI02\`
- **Kết luận:** Chưa đủ điều kiện đề nghị duyệt G0–G1 (giữ `dataset_manifest.json` ở trạng thái `draft`, G0/G1 `pending`).

---

## 1. Dữ liệu nhận được, kiểm kê & mã SHA-256 (T021)

| Bộ dữ liệu / Tệp | Số lượng / Dung lượng | Kết quả kiểm tra cục bộ | Mã SHA-256 (đã xác minh) | Quyết định G0 |
| :--- | :--- | :--- | :--- | :--- |
| **TweetSumm** | 1.099 hội thoại (879 train, 110 valid, 110 test), 11.179 tweet | Không trùng `conversation_id` giữa ba tập. Đã ghép `twcs.csv`, không thiếu tweet ở 650 hội thoại được lấy | Đã lưu cục bộ ngoài Git | **Nguồn thô ứng viên** (chờ G0 chấp thuận; phải viết và duyệt mô tả mới) |
| **`twcs.csv`** | 516.508.641 byte | Đã ghép đầy đủ với `queue.csv` | `CD297FCFA1BF6F99938BE242E8E578980BC6D1B96ADC8691ABEC9A39175B03C0` | **Nguồn thô ứng viên** (chờ xác nhận lại trên trang Kaggle) |
| **`queue.csv`** | 650 hội thoại ứng viên (`Get-Content` đếm 7.944 dòng text do có ký tự xuống dòng trong ô) | **Chưa gắn nhãn**; che thông tin tự động chưa thay được rà soát thủ công | `903A3138061B7290EA7FE5022F5A251FE010155051021EF0EA39F7A7ACF49B75` | **Chưa gắn nhãn** (lưu ngoài Git, chưa tính là cặp đã duyệt) |
| **E2E** | 42.061 / 4.672 / 4.693 dòng (train/dev/test) | Không trùng MR giữa ba tập | Không đối chiếu (`SOURCE_MANIFEST.json` không có trên máy) | **Loại bỏ** (không liên quan công việc/giờ công) |
| **Tệp `LICENSE` gửi kèm** | — | Chưa rõ thuộc bộ nào | — | Cần làm rõ phạm vi trước khi chốt G0 |

---

## 2. Giấy phép cần xác nhận (G0)

| Thành phần | Giấy phép | Tình trạng |
| :--- | :--- | :--- |
| **TweetSumm** | CDLA-Sharing 1.0 (theo README) | Chờ Leader xác nhận G0 |
| **`twcs.csv`** (Kaggle, `thoughtvector/customer-support-on-twitter`) | CC BY-NC-SA 4.0, phi thương mại | Chờ xác nhận lại trên trang Kaggle |
| **E2E** | CC BY-SA 4.0 | Đã loại bỏ khỏi phạm vi AI-02 |
| **Tệp `LICENSE` gửi kèm** | CC0 1.0 | Chưa rõ thuộc bộ nào — cần làm rõ ở G0 |

---

## 3. Đề xuất phương án kỹ thuật, 2 baseline, 2 ablation & tiêu chí đánh giá (T022 — chờ chốt G0)

- **Ngôn ngữ mô tả đầu ra (`comment_ref`):** Tiếng Anh (đồng bộ với ngôn ngữ nguồn TweetSumm để đảm bảo độ chính xác khi chấm `evidence_spans` và fine-tune model nội bộ).
- **Môi trường huấn luyện nội bộ (offline theo `LOCAL-01..03`):** Intel Core Ultra 5 135H / RAM 24 GB / GPU tích hợp Intel Graphics (không GPU rời) — không dùng API AI bên ngoài.
- **Model tự fine-tune đề xuất:** Model seq2seq mã nguồn mở cỡ nhỏ chạy nội bộ (ví dụ `t5-small` / `flan-t5-small`), kèm validator kiểm tra giữ nguyên thời gian/mốc và chặn tiết lộ thông tin cấm.
- **2 Baseline tối thiểu (cùng split/input):**
  1. Template tóm ý (rule-based / trích xuất theo mẫu).
  2. Model nền chưa fine-tune (chạy zero-shot trên cùng backbone đóng băng).
- **2 Ablation tối thiểu:**
  1. Bỏ validator kiểm tra nguồn (`evidence_spans` + ràng buộc trạng thái).
  2. Bỏ nhóm dữ liệu khó (hoặc thay đổi dữ liệu/loss kiểm soát tiết lộ).
- **Tiêu chí đánh giá (*Grounded generation*):** ≥ 95% factual claims có nguồn hỗ trợ; ≥ 90% ca thiếu nguồn cảnh báo/từ chối đúng; ≥ 80% ca `answerable` đủ ý theo rubric; phân tích ≥ 20 lỗi model và kiểm thử ≥ 30 ca tích hợp.

---

## 4. Quy chuẩn gán nhãn & kiểm thử kỹ thuật đã đạt (T023)

- `Modules/Timesheets/AI/AI-02/labeling_guide.md`: **Đạt** (`source_status`, `decision`, `evidence_spans` `[start, end)`, `group_id`, `redaction_checked: true`, cấm commit dữ liệu thô).
- Công cụ kiểm kê (`prepare.py`, `prepare_dataset.py`): **PASS**.
- Kiểm thử Python: **8/8 PASS**.
- Đã tách dữ liệu thô sang `D:\HK5 2026-2027\Lập trình web\DuLieu_AI02\`.

---

## 5. Số mẫu AI-02 (Hiện trạng G1 — T024)

| Chỉ tiêu (`TSH-AI-02-RQ-03`) | Đã tạo khung | Đã gán nhãn & duyệt | Còn thiếu |
| :--- | :--- | :--- | :--- |
| Cặp đã duyệt (`reviewed_pairs >= 500`) | 650 hội thoại (`queue.csv`, ngoài Git) | 0 | 500 |
| Đầu vào test độc lập (`>= 100`) | 0 | 0 | 100 |
| Test thiếu/mâu thuẫn nguồn (`>= 20%`) | 0 | 0 | >= 20/100 |

---

## 6. Việc còn mở & Xác nhận (T025)

- [ ] **G0 (Leader chốt):** Chấp thuận nguồn `TweetSumm` + `twcs.csv` (loại `E2E`); làm rõ `LICENSE` (`CC0 1.0`); phê duyệt `T022`.
- [ ] **T025 (Rà soát chéo):** TV3 — Phan Trần Vi Vi kiểm tra chéo và để lại xác nhận trên PR `feat/timesheets-ai-02-week1`.
- [ ] **G1 (Tuần 2):** Gắn nhãn thủ công `queue.csv` (≥ 500 cặp đã duyệt, ≥ 100 test, ≥ 20% ca thiếu/mâu thuẫn), chấm đôi ≥ 20% với TV4 (Nguyễn Tường Văn), phân xử ca bất đồng, chạy `prepare_dataset.py --write`.

- **TV5:** Võ Hoàng Hải Yến — Ngày: 27/12/2026
- **TV3 (Rà soát chéo):** Phan Trần Vi Vi — Ngày: ..../..../2026 *(chờ xác nhận trên PR)*
- **TV4 (Chấm đôi G1):** Nguyễn Tường Văn — Ngày: ..../..../2026
```[cite: 20, 21, 22, 23]

#### Bước 2: Push bản đồng bộ lên nhánh riêng
```powershell
git add docs/timesheets/TV5_ra_soat_G0_G1.md docs/timesheets/tv5-review-week1.md
git status
git commit -m "docs(timesheets): sync TV5 week 1 reports (SHA-256, T022, reviewers)"
git push origin feat/timesheets-ai-02-week1