# Quy ước cho mọi phiên làm việc trên repo hop-viec

## Hướng dẫn chung: bắt buộc khi thêm công cụ hay tính năng
Thầy Tuấn tra lại cách dùng ở tab **Hướng dẫn** (`https://hopviec.diemdanhsv.com/#huong-dan`). Vì vậy:

1. Mỗi PR thêm hoặc đổi một công cụ / tính năng mà thầy phải tự mở, bấm hay nhớ (tab mới, file `.bat` trên máy nhà, địa chỉ web, cổng, cách nối) **phải** thêm hoặc sửa mục tương ứng trong `public_html/huong_dan.php` trong cùng PR.
2. Mỗi mục có đủ trường: `id`, `ten`, `nhom`, `dung_de`, `mo`, `bam`, `buoc`, `loi`, `nguon`, `cap_nhat` (khuôn ghi ở đầu tệp). File cần bấm ghi đường dẫn đầy đủ trên máy nhà (vd `D:\2026-12-Mohinh24 GPU\...`), kèm điều thầy sẽ thấy (vd cửa sổ hiện "Press any key" thì đóng được).
3. Viết tiếng Việt có dấu, câu ngắn, theo thứ tự thầy làm. Không ghi mật khẩu, API key, MCP token, URL có mã bí mật.
4. Chạy `php tests/huong_dan_test.php` (CI cũng chạy) trước khi mở PR.
5. Công cụ chỉ nằm trên máy nhà (không có mã trong repo này) cũng thêm mục ở đây, vì đây là nơi thầy tra.

## Khác
- Mở nhánh + PR, không tự merge; merge `main` là Hostinger tự deploy.
- Mọi việc làm trên máy nhà ghi `log.md` trong thư mục của việc đó.
