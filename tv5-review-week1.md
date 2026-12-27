# Báo cáo Tuần 1 · TV5 · TSH-AI-02 (Rà soát & Chốt G0–Chuẩn bị G1)

- **Phụ trách:** TV5 — Võ Hoàng Hải Yến
- **Rà soát chéo (Tuần 1 / T025):** TV3 — Phan Trần Vi Vi
- **Chấm đôi G1 (TV4):** Nguyễn Tường Văn
- **Người phân xử ca bất đồng (người thứ 3):** Vi Vi
- **Ngày cập nhật:** 27/12/2026
- **Phạm vi yêu cầu:** `TSH-FR-07 → TSH-MF-07 → TSH-AC-07` (Sinh mô tả công việc khách hàng từ log có nguồn)
- **Kho dữ liệu thô nội bộ (ngoài Git):** `D:\HK5 2026-2027\Lập trình web\DuLieu_AI02\`
- **Trạng thái cổng:** **G0: `approved`** | **G1: `pending`** (`dataset_manifest.json` giữ `status: draft`)

---

## 1. Kết quả kiểm kê dữ liệu thô, SHA-256 & Giấy phép (T021 — Đã duyệt G0)

| Bộ dữ liệu / Tệp | Số lượng / Dung lượng | Giấy phép | Mã SHA-256 (đã xác minh cục bộ) | Quyết định G0 |
| :--- | :--- | :--- | :--- | :--- |
| **TweetSumm** | 1.099 hội thoại (879 train, 110 valid, 110 test), 11.179 tweet | CDLA-Sharing 1.0 | Đã lưu cục bộ ngoài Git | **Đã duyệt G0** (nguồn thô ứng viên; phải viết và duyệt mô tả mới) |
| **`twcs.csv`** | 516.508.641 byte | CC BY-NC-SA 4.0 (Kaggle, phi thương mại) | `CD297FCFA1BF6F99938BE242E8E578980BC6D1B96ADC8691ABEC9A39175B03C0` | **Đã duyệt G0** (nguồn thô ứng viên) |
| **`queue.csv`** | 650 hội thoại ứng viên (`Get-Content` đếm 7.944 dòng text do có ký tự xuống dòng trong ô) | Dẫn xuất từ TweetSumm + `twcs.csv` | `903A3138061B7290EA7FE5022F5A251FE010155051021EF0EA39F7A7ACF49B75` | **Chưa gắn nhãn** (lưu ngoài Git, chưa tính là cặp đã duyệt) |
| **E2E** | 42.061 / 4.672 / 4.693 dòng | CC BY-SA 4.0 | Không đối chiếu (`SOURCE_MANIFEST.json` không có trên máy) | **Đã loại bỏ** (mô tả nhà hàng, không liên quan công việc/giờ công) |
| **Tệp `LICENSE` gửi kèm** | — | CC0 1.0 | — | Đã đưa vào quyết định G0 của Leader |

---

## 2. Quy chuẩn gán nhãn, công cụ & an toàn dữ liệu đã đạt (T023)

- `Modules/Timesheets/AI/AI-02/labeling_guide.md`: **Đạt**
  - `source_status` chỉ nhận `ok`, `missing`, `conflicting` (ưu tiên `conflicting` nếu vừa thiếu vừa mâu thuẫn; đánh giá độc lập với `decision`).
  - `decision` chỉ nhận `answer`, `warn`, `abstain`, `unknown`.
  - `evidence_spans` dùng khoảng ký tự Unicode nửa mở `[start, end)` tính từ 0 trên bản nguồn đã ẩn danh.
  - Mọi biến thể, bản dịch, đoạn diễn đạt lại dùng chung `group_id` để chống rò rỉ train/test.
  - Bắt buộc ẩn danh thủ công (`redaction_checked: true`) trước khi chốt nhãn; không commit dữ liệu thô, danh sách ID hay file phân xử lên Git.
- Công cụ kiểm kê (`prepare.py`, `prepare_dataset.py`): **PASS**.
- Kiểm thử Python: **8/8 PASS**.
- Đã tách toàn bộ dữ liệu thô (`tsh_ai02_bang_gan_nhan`, `tweetsumm`) ra khỏi repo Git sang `D:\HK5 2026-2027\Lập trình web\DuLieu_AI02\`.

---

## 3. Phương án huấn luyện, 2 baseline, 2 ablation & tiêu chí đánh giá (T022 — Đã duyệt G0)

- **Ngôn ngữ mô tả đầu ra (`comment_ref`):** Tiếng Anh (đồng bộ với nguồn TweetSumm để đảm bảo độ chính xác khi chấm `evidence_spans` và fine-tune model nội bộ).
- **Môi trường chạy offline (`LOCAL-01..03`):** Intel Core Ultra 5 135H / RAM 24 GB / GPU tích hợp Intel Graphics (không GPU rời) — không gọi API AI bên ngoài.
- **Model tự fine-tune đề xuất:** Model seq2seq mã nguồn mở cỡ nhỏ chạy nội bộ (ví dụ `t5-small` / `flan-t5-small`), kèm validator kiểm tra giữ nguyên thời gian/mốc và chặn tiết lộ thông tin cấm.
- **2 Baseline tối thiểu (cùng split/input):**
  1. Template tóm ý (rule-based / trích xuất theo mẫu).
  2. Model nền chưa fine-tune (chạy zero-shot trên cùng backbone đóng băng).
- **2 Ablation tối thiểu:**
  1. Bỏ validator kiểm tra nguồn (`evidence_spans` + ràng buộc trạng thái).
  2. Bỏ nhóm dữ liệu khó (hoặc thay đổi dữ liệu/loss kiểm soát tiết lộ).
- **Tiêu chí đánh giá (*Grounded generation*):** ≥ 95% factual claims có nguồn hỗ trợ; ≥ 90% ca thiếu nguồn cảnh báo/từ chối đúng; ≥ 80% ca `answerable` đủ ý theo rubric; phân tích ≥ 20 lỗi model và kiểm thử ≥ 30 ca tích hợp.

---

## 4. Hiện trạng số lượng mẫu & Kế hoạch Tuần 2 (Cổng G1 — T024)

| Chỉ tiêu (`TSH-AI-02-RQ-03`) | Đã tạo khung | Đã gán nhãn & duyệt | Còn thiếu |
| :--- | :--- | :--- | :--- |
| Cặp đã duyệt (`reviewed_pairs >= 500`) | 650 hội thoại (`queue.csv`, ngoài Git) | 0 | 500 |
| Đầu vào test độc lập (`>= 100`) | 0 | 0 | 100 |
| Test thiếu/mâu thuẫn nguồn (`>= 20%`) | 0 | 0 | >= 20/100 |

**Kế hoạch thực hiện Tuần 2 (để đạt G1):**
1. Gắn nhãn thủ công, ẩn danh và duyệt đủ **≥ 500 cặp** + **100 test độc lập** (bổ sung đủ các ca khó: *secret, nhầm tên khách, số giờ mâu thuẫn, không có note, công việc đang làm chưa xong, ca kết hợp*).
2. Chấm đôi độc lập tối thiểu **20% mẫu kiểm tra** với TV4 (Nguyễn Tường Văn); tính agreement trước phân xử; người thứ 3 (Vi Vi) phân xử các ca bất đồng.
3. Chuyển sang `.jsonl` ngoài Git, chạy `Modules/Timesheets/AI/AI-02/prepare_dataset.py --write` để khóa mã SHA-256 và split IDs vào `dataset_manifest.json`.

---

## 5. Xác nhận

- **TV5:** Võ Hoàng Hải Yến — Ngày: 27/12/2026
- **TV3 (Rà soát chéo T025):** Phan Trần Vi Vi — *Đã rà soát chéo trên PR `feat/timesheets-ai-02-week1`*
- **TV4 (Chấm đôi G1):** Nguyễn Tường Văn — *Phối hợp giai đoạn Tuần 2 / G1*
- **Leader (Chốt G0):** *Đã phê duyệt G0 (`T021` & `T022`) trên PR `feat/timesheets-ai-02-week1`* — Ngày: 27/12/2026
```[cite: 18, 19, 20, 21, 22]



