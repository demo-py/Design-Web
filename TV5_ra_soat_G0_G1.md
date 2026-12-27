# TV5 · TSH-AI-02 · Biên bản rà soát trước G0–G1

Cập nhật: 27/12/2026  
Phụ trách: TV5 — Võ Hoàng Hải Yến  
**Kết luận: Chưa đủ điều kiện đề nghị duyệt G0–G1 (giữ trạng thái `draft` / `pending`).**

## 1. Dữ liệu nhận được

| Bộ | Số lượng | Kết quả kiểm tra |
|---|---|---|
| TweetSumm | 1.099 hội thoại (879 train, 110 valid, 110 test), 11.179 tweet | Không trùng `conversation_id` giữa ba tập. Đã ghép `twcs.csv`, không thiếu tweet ở 650 hội thoại được lấy |
| E2E | 42.061 / 4.672 / 4.693 dòng (train/dev/test) | Không trùng MR giữa ba tập. |

Đã nhận `twcs.csv` (516.508.641 byte). Đã tạo `queue.csv` gồm 650 hội thoại (lưu tại kho nội bộ ngoài Git: `D:\DuLieu_AI02\`), **chưa gắn nhãn**. Che thông tin tự động chưa thay được rà soát thủ công.

## 2. Đánh giá độ phù hợp

| Bộ | Đánh giá | Đề xuất |
|---|---|---|
| TweetSumm | Hội thoại chăm sóc khách hàng, tóm tắt do người viết. Không phải ghi chú nội bộ; tóm tắt không phải mô tả đã được người phụ trách duyệt cho khách; tiếng Anh | Ứng viên nguồn thô, **chờ G0 chấp thuận**, phải viết và duyệt mô tả mới |
| E2E | Mô tả nhà hàng, không liên quan công việc hay giờ công | Loại bỏ, không tính vào 500 cặp hoặc tập test |

## 3. Giấy phép cần xác nhận

| Thành phần | Giấy phép |
|---|---|
| TweetSumm | CDLA-Sharing 1.0 (theo README) |
| `twcs.csv` (Kaggle, `thoughtvector/customer-support-on-twitter`) | CC BY-NC-SA 4.0, phi thương mại (cần xác nhận trên trang Kaggle) |
| E2E | CC BY-SA 4.0 |
| Tệp `LICENSE` gửi kèm | CC0 1.0, chưa rõ thuộc bộ nào |

## 4. Cấu hình & ngôn ngữ đề xuất (G0)

- **Ngôn ngữ mô tả đầu ra (`comment_ref`):** Tiếng Anh (đồng bộ với ngôn ngữ nguồn TweetSumm để đảm bảo độ chính xác khi chấm `evidence_spans` và fine-tune model nội bộ).
- **Môi trường huấn luyện nội bộ (offline theo `LOCAL-01..03`):** Intel Core Ultra 5 135H / RAM 24 GB / GPU tích hợp Intel Graphics (không GPU rời) — không dùng API AI bên ngoài.

## 5. Số mẫu AI-02

| Chỉ tiêu | Đã rà soát | Còn thiếu |
|---|---|---|
| Cặp đã duyệt ≥ 500 | 0 | 500 |
| Đầu vào test ≥ 100 | 0 | 100 |
| Test thiếu/mâu thuẫn nguồn ≥ 20% | chưa đo được | ít nhất 20 nếu test có 100 |

## 6. Việc còn mở

- [ ] G0: chấp thuận nguồn, chốt ngôn ngữ mô tả, phân công người duyệt, người chấm thứ hai (TV4), người phân xử và máy huấn luyện.
- [ ] Gắn nhãn, ẩn danh thủ công (`redaction_checked: true`), viết và duyệt mô tả mới (`comment_ref`).
- [ ] Ca bí mật, nhầm khách, mâu thuẫn số giờ, trạng thái đang làm chưa xong, ca kết hợp: cần đo độ bao phủ; TweetSumm có thể không đủ.
- [ ] Rà gần trùng và nguồn dùng chung với AI-01.
- [ ] Chạy `Modules/Timesheets/AI/AI-02/prepare_dataset.py --write` (với tệp `.jsonl` ngoài Git) và chấm đôi ≥ 20% tập test.
- [ ] TV4 rà soát chéo.

`dataset_manifest.json` chưa sửa: giữ `draft`, G0/G1 `pending`.

## Xác nhận

- TV5: Võ Hoàng Hải Yến  Ngày: 27/12/2026
- TV4: ....................  Ngày: ..........