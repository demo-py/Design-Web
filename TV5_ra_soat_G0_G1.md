
# TV5 · TSH-AI-02 · Biên bản rà soát trước G0–G1

- **Cập nhật:** 27/12/2026
- **Phụ trách:** TV5 — Võ Hoàng Hải Yến
- **Rà soát chéo (Tuần 1 / T025):** TV3 — Phan Trần Vi Vi
- **Chấm đôi G1 (TV4):** Nguyễn Tường Văn
- **Người phân xử ca bất đồng (người thứ 3):** Vi Vi
- **Phạm vi yêu cầu:** `TSH-FR-07 → TSH-MF-07 → TSH-AC-07` (Sinh mô tả công việc khách hàng từ log có nguồn)
- **Kho dữ liệu thô nội bộ (ngoài Git):** `D:\HK5 2026-2027\Lập trình web\DuLieu_AI02\`
- **Kết luận:** **Đã hoàn thành & được duyệt G0 (Tuần 1); giữ G1 ở trạng thái `pending` (chuyển sang Tuần 2 gán nhãn)** (`dataset_manifest.json` giữ `status: draft`).

---

## 1. Dữ liệu nhận được, kiểm kê & mã SHA-256 (T021 — Đã duyệt G0)

| Bộ dữ liệu / Tệp | Số lượng / Dung lượng | Kết quả kiểm tra cục bộ | Mã SHA-256 (đã xác minh) | Quyết định G0 |
| :--- | :--- | :--- | :--- | :--- |
| **TweetSumm** | 1.099 hội thoại (879 train, 110 valid, 110 test), 11.179 tweet | Không trùng `conversation_id` giữa ba tập. Đã ghép `twcs.csv`, không thiếu tweet ở 650 hội thoại được lấy | Đã lưu cục bộ ngoài Git | **Đã duyệt G0** (nguồn thô ứng viên; phải viết và duyệt mô tả mới) |
| **`twcs.csv`** | 516.508.641 byte | Đã ghép đầy đủ với `queue.csv` | `CD297FCFA1BF6F99938BE242E8E578980BC6D1B96ADC8691ABEC9A39175B03C0` | **Đã duyệt G0** (nguồn thô ứng viên) |
| **`queue.csv`** | 650 hội thoại ứng viên (`Get-Content` đếm 7.944 dòng text do có ký tự xuống dòng trong ô) | **Chưa gắn nhãn**; che thông tin tự động chưa thay được rà soát thủ công | `903A3138061B7290EA7FE5022F5A251FE010155051021EF0EA39F7A7ACF49B75` | **Chưa gắn nhãn** (lưu ngoài Git, chưa tính là cặp đã duyệt) |
| **E2E** | 42.061 / 4.672 / 4.693 dòng (train/dev/test) | Không trùng MR giữa ba tập | Không đối chiếu (`SOURCE_MANIFEST.json` không có trên máy) | **Đã loại bỏ** (không liên quan công việc/giờ công) |
| **Tệp `LICENSE` gửi kèm** | — | CC0 1.0 | — | Đã đưa vào quyết định G0 của Leader |

---

## 2. Đánh giá độ phù hợp

| Bộ dữ liệu | Đánh giá | Quyết định G0 |
| :--- | :--- | :--- |
| **TweetSumm** | Hội thoại chăm sóc khách hàng, tóm tắt do người viết. Không phải ghi chú nội bộ; tóm tắt không phải mô tả đã được người phụ trách duyệt cho khách; tiếng Anh | **Đã duyệt G0** làm nguồn thô ứng viên; bắt buộc viết và duyệt mô tả mới |
| **E2E** | Mô tả nhà hàng, không liên quan công việc hay giờ công | **Đã loại bỏ**, không tính vào 500 cặp hoặc tập test |

---

## 3. Giấy phép (G0)

| Thành phần | Giấy phép | Tình trạng |
| :--- | :--- | :--- |
| **TweetSumm** | CDLA-Sharing 1.0 (theo README) | Đã duyệt G0 |
| **`twcs.csv`** (Kaggle, `thoughtvector/customer-support-on-twitter`) | CC BY-NC-SA 4.0, phi thương mại | Đã duyệt G0 |
| **E2E** | CC BY-SA 4.0 | Đã loại bỏ khỏi phạm vi AI-02 |
| **Tệp `LICENSE` gửi kèm** | CC0 1.0 | Đã đưa vào quyết định G0 của Leader |

---

## 4. Phương án kỹ thuật, 2 baseline, 2 ablation & tiêu chí đánh giá (T022 — Đã duyệt G0)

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

## 5. Quy chuẩn gán nhãn & kiểm thử kỹ thuật đã đạt (T023)

- `Modules/Timesheets/AI/AI-02/labeling_guide.md`: **Đạt** (`source_status`, `decision`, `evidence_spans` `[start, end)`, `group_id`, `redaction_checked: true`, cấm commit dữ liệu thô).
- Công cụ kiểm kê (`prepare.py`, `prepare_dataset.py`): **PASS**.
- Kiểm thử Python: **8/8 PASS**.
- Đã tách dữ liệu thô sang `D:\HK5 2026-2027\Lập trình web\DuLieu_AI02\`.

---

## 6. Số mẫu AI-02 (Hiện trạng G1 — T024)

| Chỉ tiêu (`TSH-AI-02-RQ-03`) | Đã tạo khung | Đã gán nhãn & duyệt | Còn thiếu |
| :--- | :--- | :--- | :--- |
| Cặp đã duyệt (`reviewed_pairs >= 500`) | 650 hội thoại (`queue.csv`, ngoài Git) | 0 | 500 |
| Đầu vào test độc lập (`>= 100`) | 0 | 0 | 100 |
| Test thiếu/mâu thuẫn nguồn (`>= 20%`) | 0 | 0 | >= 20/100 |

---

## 7. Trạng thái công việc & Xác nhận

- [x] **G0 (Leader chốt):** Chấp thuận nguồn `TweetSumm` + `twcs.csv` (loại `E2E`); làm rõ `LICENSE` (`CC0 1.0`); phê duyệt `T022`.
- [x] **T025 (Rà soát chéo):** TV3 — Phan Trần Vi Vi kiểm tra chéo và xác nhận trên PR `feat/timesheets-ai-02-week1`.
- [ ] **G1 — Gắn nhãn & ẩn danh (Tuần 2):** Hoàn thành ≥ 500 cặp đã duyệt và ≥ 100 đầu vào test độc lập từ `queue.csv`, ẩn danh thủ công (`redaction_checked: true`), viết và duyệt mô tả mới (`comment_ref`).
- [ ] **G1 — Ca khó bắt buộc (Tuần 2):** Đo độ bao phủ và bổ sung đủ các ca khó (*note có secret, nhầm tên khách, số giờ mâu thuẫn, không có note, công việc đang làm chưa xong, và ca kết hợp ≥ 2 điều kiện khó*).
- [ ] **G1 — Chống trùng lặp (Tuần 2):** Rà gần trùng và nguồn dùng chung với AI-01.
- [ ] **G1 — Chấm đôi & khóa manifest (Tuần 2):** Chấm đôi độc lập ≥ 20% mẫu kiểm tra với TV4 (Nguyễn Tường Văn), tính agreement trước phân xử, Vi Vi phân xử ca bất đồng; xuất `.jsonl` ngoài Git và chạy `Modules/Timesheets/AI/AI-02/prepare_dataset.py --write` để khóa `dataset_manifest.json`.

- **TV5:** Võ Hoàng Hải Yến — Ngày: 27/12/2026
- **TV3 (Rà soát chéo T025):** Phan Trần Vi Vi — *Đã rà soát chéo trên PR `feat/timesheets-ai-02-week1`*
- **TV4 (Chấm đôi G1):** Nguyễn Tường Văn — *Phối hợp giai đoạn Tuần 2 / G1*
- **Leader (Chốt G0):** *Đã phê duyệt G0 (`T021` & `T022`) trên PR `feat/timesheets-ai-02-week1`* — Ngày: 27/12/2026
```[cite: 18, 19, 20, 21, 22]

