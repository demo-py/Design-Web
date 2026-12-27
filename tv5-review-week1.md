# Báo cáo Tuần 1 · TV5 · TSH-AI-02 (Rà soát & Chốt G0–Chuẩn bị G1)

* **Phụ trách:** TV5 — Võ Hoàng Hải Yến
* **Kiểm tra chéo (TV4):** Nguyễn Tường Văn
* **Người phân xử ca bất đồng (người thứ 3):** Vi Vi
* **Ngày cập nhật:** 27/12/2026
* **Phạm vi yêu cầu:** TSH-FR-07 → TSH-MF-07 → TSH-AC-07 (Sinh mô tả công việc khách hàng từ log có nguồn)

---

## 1. Kết quả kiểm kê dữ liệu thô & Giấy phép (G0)
| Bộ dữ liệu | Số lượng | Giấy phép | Kết quả kiểm tra | Quyết định G0 |
| :--- | :--- | :--- | :--- | :--- |
| **TweetSumm** | 1.099 hội thoại (879 train, 110 valid, 110 test), 11.179 tweet | CDLA-Sharing 1.0 | Không trùng `conversation_id` giữa 3 tập; đã ghép đủ tweet cho 650 hội thoại trong `queue.csv` | **Nguồn thô ứng viên** (phải viết và duyệt mô tả mới) |
| **twcs.csv** | 516.508.641 byte | CC BY-NC-SA 4.0 (Kaggle) | Đã ghép đầy đủ với `queue.csv` | **Nguồn thô ứng viên** (chờ xác nhận lại trên trang Kaggle) |
| **E2E** | 42.061 / 4.672 / 4.693 dòng | CC BY-SA 4.0 | SHA-256 khớp `SOURCE_MANIFEST.json` | **Loại bỏ** (không liên quan công việc/giờ công) |
| **Tệp LICENSE gửi kèm** | — | CC0 1.0 | Chưa rõ thuộc bộ nào | Cần làm rõ phạm vi trước khi chốt G0 |

* **Ngôn ngữ mô tả đầu ra (`comment_ref`):** Tiếng Anh (đồng bộ với ngôn ngữ nguồn TweetSumm để đảm bảo độ chính xác khi chấm `evidence_spans` và fine-tune model nội bộ).
* **Môi trường huấn luyện nội bộ (offline theo LOCAL-01..03):** Intel Core Ultra 5 135H / RAM 24 GB / GPU tích hợp Intel Graphics (không GPU rời) — không dùng API AI bên ngoài.

---

## 2. Quy chuẩn gán nhãn & An toàn dữ liệu đã chốt
* Đã cập nhật `Modules/Timesheets/AI/AI-02/labeling_guide.md`:
  * `source_status` chỉ nhận `ok`, `missing`, `conflicting` (ưu tiên `conflicting` nếu vừa thiếu vừa mâu thuẫn; đánh giá độc lập với `decision`).
  * `decision` chỉ nhận `answer`, `warn`, `abstain`, `unknown`.
  * `evidence_spans` dùng khoảng ký tự Unicode nửa mở `[start, end)` tính từ 0 trên bản nguồn đã ẩn danh.
  * Mọi biến thể, bản dịch, đoạn diễn đạt lại dùng chung `group_id` để chống rò rỉ train/test.
  * Bắt buộc ẩn danh thủ công (`redaction_checked: true`) trước khi chốt nhãn; không commit dữ liệu thô, danh sách ID hay file phân xử lên Git.
* Đã tách dữ liệu thô (`tsh_ai02_bang_gan_nhan`, `tweetsumm`) ra kho nội bộ ngoài Git (`D:\DuLieu_AI02\`).
* Đã chuẩn bị cấu trúc `Modules/Timesheets/AI/AI-02/prepare_dataset.py` và `Modules/Timesheets/AI/prepare.py` sẵn sàng kiểm kê ở Tuần 2 (sau khi gán nhãn xong).

---

## 3. Hiện trạng số lượng mẫu & Kế hoạch Tuần 2 (Cổng G1)
| Chỉ tiêu (TSH-AI-02-RQ-03) | Đã tạo khung | Đã gán nhãn & duyệt | Còn thiếu |
| :--- | :--- | :--- | :--- |
| Cặp đã duyệt (`reviewed_pairs >= 500`) | 650 (`queue.csv`, ngoài Git) | 0 | 500 |
| Đầu vào test độc lập (`>= 100`) | 0 | 0 | 100 |
| Test thiếu/mâu thuẫn nguồn (`>= 20%`) | 0 | 0 | >= 20/100 |

**Kế hoạch thực hiện Tuần 2 (để đạt G1):**
1. Gắn nhãn thủ công, ẩn danh và duyệt đủ **>= 500 cặp** + **100 test độc lập** (bổ sung đủ các ca khó: *secret, nhầm tên khách, số giờ mâu thuẫn, không có note, công việc đang làm chưa xong, ca kết hợp*).
2. Chấm đôi độc lập tối thiểu **20% mẫu kiểm tra** với TV4; tính agreement trước phân xử; người thứ 3 phân xử các ca bất đồng.
3. Chuyển sang `.jsonl` ngoài Git, chạy `Modules/Timesheets/AI/AI-02/prepare_dataset.py --write` để khóa mã SHA-256 và split IDs vào `dataset_manifest.json`.

---

## 4. Xác nhận
* **TV5:** Võ Hoàng Hải Yến  Ngày: 27/12/2026
* **TV4:** ..................................  Ngày: ..../..../2026