# Hộp việc đội agent

Kho việc dùng chung cho Tuấn và đội AI (Claude, Gemini, NotebookLM, Antigravity, Gemini Spark).
Một nơi duy nhất để: nhập dự án/việc → giao cho từng AI → nhận kết quả → theo dõi token/credit tiêu hao.

```
Tuấn (trình duyệt) ──┐
Claude.ai / Cowork ──┤  MCP (HTTPS)        ┌─ public_html/index.php  giao diện
Gemini Spark ────────┼────────────────────►│  api.php                 REST JSON
Antigravity ─────────┤                     │  mcp.php                 MCP server (Streamable HTTP)
Claude Code ─────────┘                     └─ data/hopviec.sqlite     dữ liệu
```

## Thư mục

| Đường dẫn | Vai trò |
|---|---|
| `public_html/` | Toàn bộ web app (PHP 8 + SQLite, không cần MySQL, không cần Composer) |
| `public_html/setup.php` | Chạy **một lần** sau deploy: đặt mật khẩu, sinh API key + MCP token vào `config.php` |
| `setup/` | Script cài MCP trên máy Windows của Tuấn (Gemini API, Antigravity → Claude Desktop) |
| `web/hop-viec.html` | Bản thử dạng artifact Claude (không dùng khi đã có host) |
| `docs/` | Prompt cho Spark, quy tắc đội agent |

## Deploy lên Hostinger (shared hosting, subdomain `hopviec.diemdanhsv.com`)

1. **Tạo subdomain** `hopviec` (hPanel → Websites → diemdanhsv.com → Subdomains). Hostinger tạo site riêng `hopviec.diemdanhsv.com` với document root `domains/hopviec.diemdanhsv.com/public_html`.
2. **Bật SSL** cho subdomain (thường tự động).
3. **Git deploy**: hPanel → website `hopviec.diemdanhsv.com` → Advanced → Git → Tiếp tục với GitHub → chọn repo `hop-viec`, nhánh `main`, **thư mục cài đặt: `public_html`** (đúng gốc web, không thêm cấp con). File `.htaccess` ở gốc repo tự chuyển mọi request vào thư mục `public_html/` của repo, nên URL sạch: `https://hopviec.diemdanhsv.com/setup.php`.
4. Mở `https://hopviec.diemdanhsv.com/setup.php` → đặt mật khẩu → **ghi lại API key và MCP URL** (chỉ hiện một lần).
   Config và CSDL được ghi vào `domains/hopviec.diemdanhsv.com/hopviec-data/` (ngoài thư mục deploy) nên auto-deploy sau này không xoá mất.
5. Kiểm tra: đăng nhập được ở `https://hopviec.diemdanhsv.com/`; `curl -X POST <MCP URL> -H 'Content-Type: application/json' -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'` trả về danh sách tool.

Yêu cầu PHP ≥ 8.1 với `pdo_sqlite` (Hostinger bật sẵn).

## Nối các AI vào cùng một kho

| AI | Cách nối | Ghi chú |
|---|---|---|
| **Claude.ai / Cowork** | Settings → Connectors → *Add custom connector* → dán MCP URL (không cần OAuth) | Sau đó mọi phiên Claude đều có tool `overview`, `list_tasks`, `submit_result`… |
| **Claude Code** | `claude mcp add --transport http hop-viec <MCP URL>` | |
| **Gemini Spark** | Gemini app → Connected Apps → *Custom app* → dán MCP URL | Spark chỉ nhận việc có `who = spark` |
| **Antigravity** | Thêm vào cả 3 file `mcp_config.json`: `"hop-viec": {"serverUrl": "<MCP URL>"}` | Antigravity dùng khóa `serverUrl`, không phải `url` |
| **Gemini API / script** | REST: header `X-Api-Key: <API key>`, `X-Actor: gemini` | Xem `api.php` |

MCP token nằm trong URL. Ai có URL là ghi được vào Hộp việc, nên không đưa URL lên GitHub hay chat công khai. Muốn đổi token: xoá `config.php` trên host, chạy lại `setup.php`.

## Hợp đồng đầu ra cho mọi agent

Mỗi agent khi nộp việc (`submit_result`) phải theo khuôn, tối đa 300 từ:

```
KẾT QUẢ: <đã làm gì, số liệu chính>
VẤN ĐỀ: <vướng mắc, giả định đã dùng, hoặc "không">
CẦN QUYẾT ĐỊNH: <câu hỏi cho Tuấn, hoặc "không">
```

File sản phẩm để trên Google Drive, ghi link vào `resultLink`. Tiêu hao ghi vào `usage` của việc và `log_usage` cuối phiên. Agent không tự chuyển việc sang `xong`; Tuấn duyệt trên giao diện.

## Nút trên giao diện

- **✨ Gợi ý điền**: gửi mô tả thô cho Gemini (key dán ở ⚙ Cài đặt, lưu trong CSDL ngoài thư mục deploy), điền sẵn nhóm/giao cho/ưu tiên/hạn/mô tả theo quy tắc phân loại; Tuấn xem lại rồi bấm Thêm việc. Token Gemini dùng được cộng vào tab Tiêu hao.
- **Nhờ Claude điền**: thêm việc thô với `who=claude`, nhãn `[Claude phân loại]`; quản gia Claude phân loại trong phiên sáng (skill `tuan-phan-tich-viec-moi`).

## Tab Hướng dẫn (quên thì tra ở đây)

`https://hopviec.diemdanhsv.com/#huong-dan`: mỗi công cụ, tính năng một mục, gồm dùng để làm gì, địa chỉ cần mở, file `.bat` cần bấm, các bước và cách xử lý khi lỗi. Có ô tìm (gõ không dấu cũng được), bấm đường dẫn để chép, mỗi mục có link riêng `#huong-dan-<id>` (ví dụ `#huong-dan-train`).

- Dữ liệu nằm trong `public_html/huong_dan.php` (mảng PHP, mỗi mục một khối). Trang đọc qua `api.php?action=huong_dan` nên phải đăng nhập (hoặc API key của agent); mở thẳng tệp thì 404.
- **Quy ước:** làm công cụ hay tính năng mới thì thêm hoặc sửa mục trong `huong_dan.php` ngay trong cùng pull request. Xem `CLAUDE.md`.
- Không ghi mật khẩu, API key, MCP token vào hướng dẫn. Kiểm tra: `php tests/huong_dan_test.php`.

## Tab Train

Điều khiển việc train trên máy nhà từ trang: chạy, tạm dừng, chạy tiếp, kiểm tra dữ liệu, bật/tắt Ollama, mở Claude hoặc Antigravity trên máy nhà.

- Trạm `tram_train.py` trên máy nhà (thư mục `dieu-khien-train`) tự hỏi trang qua công cụ MCP `tram_train`; máy nhà không mở cổng. Cài một lần bằng `CAI-TRAM-HOP-VIEC.bat`.
- Chỉ phiên đăng nhập bằng mật khẩu gửi được lệnh. API key và MCP token của agent thì không.
- Lệnh thuộc danh sách cố định và chỉ áp dụng cho việc đã khai trên máy nhà. Lệnh chưa ai nhận sau 90 giây thì bỏ.
- Dữ liệu nằm trong SQLite sẵn có (bảng `lenh_train`, hai khoá `train_*` trong `settings`).

Kiểm tra tự động: `php tests/train_test.php` (cũng chạy trên mỗi pull request).
## Tab Giám sát (máy nhà)

Trạm đếm Ollama trên máy nhà (`~/.tieu-hao/tram_dem_ollama.pyw`, cổng 11434 → Ollama 11435) ghi **từng lượt gọi model** vào SQLite
(`~/.tieu-hao/so-goi.sqlite3`: lúc gọi, model, agent, việc, token vào/ra, thời gian, mã lỗi) và cứ ~1 phút đẩy một gói tổng hợp lên Hộp việc
bằng tool MCP `giam_sat_gui`. Tab **Giám sát** hiện: hôm nay (lượt, token, thời gian GPU, lỗi), bảng theo model / agent / ngày / việc (7 ngày)
và 30 lượt gọi gần nhất. Quá 5 phút không có gói mới → báo mất kết nối máy nhà.

- Ghi rõ ai gọi, việc nào: script gửi kèm header `X-Agent: tho-gpu` và `X-Viec: <id việc>` khi gọi Ollama.
- Lượt train có `nguon`: `công cụ train` (dieu-khien-train) hoặc `script riêng` (script tự viết gọi `so_buoc.tu_dong(...)`, sổ ở `D:\2026-Train-GPU\so-buoc`); `tong_buoc` có thể trống.
- `train.gpu`: chương trình đang tính toán trên GPU (`theo_doi_gpu.py` trên máy nhà hỏi `nvidia-smi pmon`): tên script gọn, card, loại (`khac` = script riêng không đếm được token, `train`, `ollama`), giờ bắt đầu.
- Mỗi dòng tổng hợp và mỗi lượt gọi có thêm `nghi`: phần token ra là suy nghĩ (đã nằm trong `ra`; `null` = lượt cũ chưa tách). Tab hiện ở cột "Suy nghĩ".
- Khoá `train` của gói: tiến độ huấn luyện trên GPU (lượt đang chạy, từng bước, các lượt gần đây) do `theo_doi_train.py` trên máy nhà đọc từ công cụ điều khiển train; hiện ở khung "Huấn luyện mô hình (train) trên GPU". Train không qua Ollama nên không có trong số token.
- Agent đọc để thanh tra: tool MCP `giam_sat` hoặc `GET api.php?action=giam_sat`.
- Gói chỉ có số liệu (không có nội dung prompt hay câu trả lời).

## Tab Bàn làm việc (đội agent trên máy nhà, không cần VPN)

Bàn làm việc gốc là app FastAPI chạy trên PC (`D:\2026-12-Mohinh24 GPU\giao-dien-agent`, cổng 8766). Tab này đưa 4 chức năng lên web:
chat mô hình cục bộ (kèm tìm web, Bộ não thứ hai, NotebookLM), giao việc đội agent CrewAI, kiểm đáp án bằng 2 mô hình, xem việc của đội.

```
Trình duyệt ─► api.php ban_gui ─► bảng ban_yc (SQLite Hostinger) ◄─ MCP ban_lay / ban_tra ─► tram_ban.py (PC) ─► Bàn làm việc 127.0.0.1:8766
```

- PC chỉ kết nối **ra ngoài** (không mở cổng). Trạm hỏi việc mỗi ~1,5 giây khi tab đang mở, ~15 giây khi không ai mở.
- Trạm chỉ chạy các loại trong danh sách cố định (`HV_BAN_LOAI` ở lib.php, `LOAI` ở tram_ban.py). Cố vấn Claude/Anti và khoá API **không** mở ra web.
- Trạm gọi Bàn làm việc kèm header `X-Tram-Ban` (khoá trong `viec/tram-ban.khoa` trên PC); `bao_mat.py` chỉ nhận khoá này từ 127.0.0.1.
- Yêu cầu chờ quá 10 phút không được nhận → báo lỗi; dữ liệu giữ 7 ngày. Nút **Mở bàn đầy đủ ↗** mở bản gốc qua NordVPN Meshnet.

## API nhanh

```
GET  api.php?action=overview
GET  api.php?action=tasks&who=spark&status=moi
POST api.php?action=tasks         {"title":"…","who":"gemini","projectId":"…","due":"2026-10-05"}
POST api.php?action=task&id=<id>  {"status":"cho_duyet","result":"…","usage":{"gemini_tokens":12000}}
POST api.php?action=usage         {"claude_tokens":30000,"note":"phiên sáng"}      (cộng dồn vào hôm nay)
POST api.php?action=suggest        {"text":"mô tả thô"}   → các trường gợi ý (cần Gemini key)
POST api.php?action=ban_gui      {"loai":"chat","thamSo":{...}}  → {id}; GET ban_xem&id=… để theo dõi
GET  api.php?action=giam_sat     → gói giám sát mới nhất từ máy nhà
GET  api.php?action=log
```

## Chạy thử trên máy

```
cd public_html && php -S 127.0.0.1:8080
```
Mở http://127.0.0.1:8080/setup.php rồi http://127.0.0.1:8080/.
