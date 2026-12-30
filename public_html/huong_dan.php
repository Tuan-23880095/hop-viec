<?php
// Hướng dẫn chung: mỗi công cụ / tính năng một mục. Tab "Hướng dẫn" (#huong-dan) đọc tệp này qua api.php?action=huong_dan.
// QUY ƯỚC: làm thêm công cụ hay tính năng mới thì thêm (hoặc sửa) một mục ở đây trong cùng pull request. Xem CLAUDE.md.
//
// Mỗi mục:
//   id        chữ thường không dấu, gạch nối (dùng cho link #huong-dan-<id>)
//   ten       tên công cụ, như thầy hay gọi
//   nhom      'web' | 'may-nha' | 'dien-thoai' | 'nen-tang'
//   dung_de   một câu: dùng để làm gì
//   mo        [[nhãn, địa chỉ], …]   địa chỉ web cần mở
//   bam       [[tệp hoặc thao tác, ghi chú], …]   file .bat/.cmd cần bấm, đường dẫn đầy đủ
//   buoc      [bước 1, bước 2, …]
//   loi       [[hiện tượng, cách xử lý], …]
//   nguon     nơi có hướng dẫn chi tiết hơn
//   cap_nhat  YYYY-MM-DD
// Không ghi mật khẩu, API key, MCP token hay URL có mã bí mật vào đây.
declare(strict_types=1);
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

$G = 'D:\\2026-12-Mohinh24 GPU';

return [
    [
        'id' => 'train',
        'ten' => 'Điều khiển train từ trang web (tab Train)',
        'nhom' => 'web',
        'dung_de' => 'Chạy, tạm dừng, chạy tiếp việc train và việc biên tập dữ liệu trên máy nhà; bật/tắt Ollama; mở Claude hoặc Antigravity trên máy nhà khi cần.',
        'mo' => [
            ['Tab Train trên Hộp việc', 'https://hopviec.diemdanhsv.com/#train'],
        ],
        'bam' => [
            ["$G\\dieu-khien-train\\CAI-TRAM-HOP-VIEC.bat", 'Bấm MỘT lần để nối máy nhà với trang. Cửa sổ hiện "Press any key" là xong, đóng được. Từ đó trạm tự chạy mỗi khi đăng nhập Windows.'],
            ["$G\\dieu-khien-train\\DIEU-KHIEN.bat", 'Cửa sổ điều khiển ngay trên máy nhà (cùng các nút như trên web).'],
            ["$G\\dieu-khien-train\\TAM-DUNG-NGAY.bat", 'Tạm dừng việc đang chạy mà không cần mở cửa sổ nào.'],
        ],
        'buoc' => [
            'Mở https://hopviec.diemdanhsv.com/#train, đăng nhập bằng mật khẩu Hộp việc.',
            'Dòng trên cùng phải báo "Máy nhà đang kết nối" (màu xanh) kèm số GB và nhiệt độ hai card.',
            'Bấm ▶ Chạy / ▶ Chạy tiếp ở việc cần làm. Muốn dừng thì bấm ⏸ Tạm dừng và chờ trạng thái "Đã tạm dừng" rồi mới tắt máy.',
            '"Kiểm tra dữ liệu" đọc lại các checkpoint, báo cái nào hỏng. "Nhờ Claude" / "Nhờ Antigravity" chỉ dùng khi có lỗi hoặc cần làm bước kế tiếp.',
        ],
        'loi' => [
            ['Báo "Máy nhà chưa kết nối"', 'Bật máy và đăng nhập Windows, chờ 1 phút. Vẫn đỏ thì bấm lại CAI-TRAM-HOP-VIEC.bat trên máy nhà.'],
            ['Lệnh báo "hết hạn"', 'Máy nhà không nhận lệnh trong 90 giây (máy tắt, ngủ, mất mạng). Kiểm tra máy rồi bấm lại.'],
            ['Nút bị mờ', 'Đang có lệnh chờ máy nhà nhận, hoặc máy chưa kết nối. Chờ vài giây.'],
            ['Muốn gỡ trạm', 'Trên máy nhà: Win+R, gõ shell:startup, xoá lối tắt "Tram train".'],
        ],
        'nguon' => "$G\\dieu-khien-train\\HUONG-DAN.md",
        'cap_nhat' => '2026-12-16',
    ],
    [
        'id' => 'ban-lam-viec',
        'ten' => 'Bàn làm việc đội agent (giao diện chat trên máy nhà)',
        'nhom' => 'may-nha',
        'dung_de' => 'Chat với mô hình cục bộ (qwen3.6:27b, gemma4:26b), tìm web, tra Bộ não thứ hai, hỏi NotebookLM, giao việc cho đội agent, xem Hộp việc, mời cố vấn Claude/Anti khi thầy bấm. Có bản rút gọn ngay trên Hộp việc (tab Bàn làm việc), không cần VPN.',
        'mo' => [
            ['Từ bất cứ đâu, không cần VPN (tab Bàn làm việc trên Hộp việc: chat, đội agent, kiểm đáp án)', 'https://hopviec.diemdanhsv.com/'],
            ['Trên chính máy nhà (bản đầy đủ)', 'http://127.0.0.1:8766'],
            ['Từ điện thoại/laptop qua NordVPN Meshnet (bật Meshnet trước)', 'http://100.66.49.244:8766'],
            ['Dự phòng qua Tailscale (cần luật tường lửa cho cổng 8766)', 'http://100.67.181.36:8766'],
        ],
        'bam' => [
            ["$G\\giao-dien-agent\\CHAY-BAN-LAM-VIEC.bat", 'Mở máy chủ, bật kèm trạm chuyển tiếp lên Hộp việc (cửa sổ thu nhỏ "Tram chuyen tiep Hop viec") và tự mở trình duyệt. Để cửa sổ đen chạy suốt; đóng nó là trang tắt. Chưa tự chạy khi mở máy: khởi động lại PC thì bấm lại.'],
        ],
        'buoc' => [
            'Trên máy nhà nhấp đúp CHAY-BAN-LAM-VIEC.bat.',
            'Lần đầu sẽ hiện trang Đặt mật khẩu (≥ 8 ký tự). Sau đó mọi máy đều phải nhập mật khẩu, nhớ 30 ngày.',
            'Gõ /tua trong ô chat để chọn skill của thầy.',
        ],
        'loi' => [
            ['Tab Bàn làm việc trên web không trả lời', 'Trên PC bấm lại CHAY-BAN-LAM-VIEC.bat (thường do máy vừa khởi động lại). Yêu cầu chờ quá 10 phút sẽ báo lỗi.'],
            ['Điện thoại không mở được', 'Kiểm tra cửa sổ CHAY-BAN-LAM-VIEC.bat còn chạy trên PC và Meshnet đang bật ở cả hai máy.'],
            ['Quên mật khẩu', "Xoá tệp $G\\giao-dien-agent\\viec\\mat-khau.json rồi mở lại trên PC để đặt mật khẩu mới."],
            ['Sai 5 lần bị khoá', 'Chờ 10 phút.'],
            ['Bộ não không trả lời', 'Bấm "Bật Bộ não" trên trang, chờ khoảng 1 phút để nạp.'],
        ],
        'nguon' => "$G\\giao-dien-agent\\HUONG-DAN.md",
        'cap_nhat' => '2026-12-16',
    ],
    [
        'id' => 'doi-agent-offline',
        'ten' => 'Đội agent offline (3 agent CrewAI chạy trên 2 GPU)',
        'nhom' => 'may-nha',
        'dung_de' => 'Giao một nhiệm vụ cho 3 agent cục bộ (nghiên cứu, biên soạn, kiểm định), chỉ dùng qwen3.6:27b và SearXNG trên máy, không gọi AI online.',
        'mo' => [],
        'bam' => [
            ["$G\\doi-agent-offline\\GIAO-VIEC.bat", 'Gõ nhiệm vụ rồi Enter. Kết quả lưu ở thư mục ketqua\\ cùng chỗ.'],
        ],
        'buoc' => [
            'Bảo đảm Docker Desktop đang chạy (để có SearXNG) và Ollama đang bật.',
            'Nhấp đúp GIAO-VIEC.bat, gõ nhiệm vụ, Enter. Một việc thường mất vài phút.',
            'Hoặc giao từ Bàn làm việc, nút 👷 Đội agent.',
        ],
        'loi' => [
            ['Không tìm được web', 'Mở Docker Desktop, chờ container searxng chạy (http://127.0.0.1:8888).'],
            ['Báo không gọi được mô hình', 'Bật Ollama (tab Train hoặc cửa sổ điều khiển train có nút Bật Ollama).'],
        ],
        'nguon' => "$G\\doi-agent-offline\\HUONG-DAN.md",
        'cap_nhat' => '2026-12-16',
    ],
    [
        'id' => 'dieu-khien-tu-dien-thoai',
        'ten' => 'Điều khiển cả màn hình PC từ điện thoại',
        'nhom' => 'dien-thoai',
        'dung_de' => 'Thao tác trực tiếp trên màn hình máy nhà khi ở xa (Remote Desktop qua Meshnet).',
        'mo' => [
            ['Địa chỉ PC trên NordVPN Meshnet', '100.66.49.244'],
            ['Địa chỉ PC trên Tailscale (dự phòng)', '100.67.181.36'],
        ],
        'bam' => [
            ['Ứng dụng Windows App (Microsoft) trên điện thoại', 'Thêm PC với địa chỉ ở trên, đăng nhập bằng tài khoản Windows của PC.'],
        ],
        'buoc' => [
            'Bật NordVPN Meshnet trên điện thoại.',
            'Mở Windows App, chọn PC 100.66.49.244.',
            'Chỉ cần làm việc với đội agent thì mở Bàn làm việc (http://100.66.49.244:8766) cho nhẹ.',
        ],
        'loi' => [
            ['Không kết nối được Remote Desktop', 'Trên PC (một lần, cần quyền quản trị): Settings → System → Remote Desktop → bật.'],
        ],
        'nguon' => "$G\\giao-dien-agent\\HUONG-DAN.md (mục Mở từ điện thoại)",
        'cap_nhat' => '2026-12-16',
    ],
    [
        'id' => 'ollama',
        'ten' => 'Ollama và trạm đếm token',
        'nhom' => 'nen-tang',
        'dung_de' => 'Chạy mô hình cục bộ trên 2×RTX 3060. Mọi công cụ gọi qua trạm đếm (cổng 11434) để ghi tiêu hao, trạm chuyển tiếp sang Ollama (cổng 11435).',
        'mo' => [
            ['Trạm đếm (công cụ gọi vào đây)', 'http://127.0.0.1:11434'],
            ['Ollama thật', 'http://127.0.0.1:11435'],
            ['Số liệu tiêu hao trên web', 'https://hopviec.diemdanhsv.com/ (tab Giám sát)'],
        ],
        'bam' => [
            ['Lối tắt "Tram dem Ollama" trong thư mục Startup', 'Tự chạy khi đăng nhập Windows.'],
            ['Nút Bật/Tắt Ollama ở tab Train', 'Tắt hẳn khi cần dồn card cho việc train.'],
        ],
        'buoc' => [],
        'loi' => [
            ['Ollama không lên sau khi đổi cài đặt', 'Trong ứng dụng Ollama, TẮT "Expose to network" (nó chiếm cổng 11434 của trạm đếm).'],
            ['ollama pull bị lỗi khi tải mô hình', 'Tạm tắt NordVPN / Threat Protection rồi tải lại.'],
            ['Tab Giám sát báo mất kết nối máy nhà', 'Trạm đếm không gửi gói quá 5 phút: kiểm tra máy nhà còn bật, đăng nhập Windows.'],
        ],
        'nguon' => 'README của repo hop-viec, mục Tab Giám sát',
        'cap_nhat' => '2026-12-16',
    ],
    [
        'id' => 'ollama-dang-lam-gi',
        'ten' => 'Cửa sổ "Ollama đang làm gì?" và nút Sao chép',
        'nhom' => 'may-nha',
        'dung_de' => 'Xem ai đang gọi Ollama, 2 GPU, tiến độ, sản phẩm vừa làm xong; chép toàn bộ ra chữ để dán vào chat, khỏi chụp ảnh.',
        'mo' => [],
        'bam' => [
            ['Lối tắt "Ollama đang làm gì" trên màn hình Desktop', 'Mở cửa sổ. Đóng cửa sổ không làm Ollama dừng.'],
            [$G . '\\SAO-CHEP-OLLAMA.bat', 'Chép ngay, không cần mở cửa sổ. Hiện "DA CHEP XONG" rồi tự đóng sau vài giây.'],
        ],
        'buoc' => [
            'Trong cửa sổ, bấm nút "Sao chép" ở góc trên bên phải (hoặc Ctrl+C). Nút đổi thành "✓ Đã chép".',
            'Sang khung chat, bấm Ctrl+V để dán.',
        ],
        'loi' => [
            ['Không thấy nút Sao chép', 'Cửa sổ đang mở là bản cũ: đóng rồi mở lại bằng lối tắt trên Desktop.'],
            ['Bản chép từ file .bat thiếu việc đang chạy', 'File .bat chỉ thấy đủ việc khi cửa sổ đang mở: mở cửa sổ, chờ vài giây rồi bấm lại.'],
            ['Báo "KHÔNG RÕ", trạm đếm không trả lời', 'Trạm đếm đang tắt hoặc cổng 11434 bị chương trình khác chiếm: xem mục Ollama và trạm đếm token.'],
        ],
        'nguon' => 'C:\\Users\\Quoc_\\.tieu-hao\\xem_ollama.pyw',
        'cap_nhat' => '2026-12-30',
    ],
    [
        'id' => 'tim-kiem-nghien-cuu',
        'ten' => 'Tìm web và nghiên cứu cục bộ (SearXNG, Local Deep Research)',
        'nhom' => 'may-nha',
        'dung_de' => 'SearXNG là máy tìm kiếm riêng cho các agent; Local Deep Research (LDR) viết báo cáo nghiên cứu bằng mô hình cục bộ.',
        'mo' => [
            ['SearXNG (chạy trong Docker, tự bật)', 'http://127.0.0.1:8888'],
            ['Local Deep Research', 'http://127.0.0.1:5000'],
        ],
        'bam' => [
            ["$G\\ldr\\chay-ldr-web.bat", 'Bật LDR (không tự chạy khi mở máy).'],
        ],
        'buoc' => [],
        'loi' => [
            ['SearXNG không mở', 'Mở Docker Desktop và chờ container searxng chạy.'],
        ],
        'nguon' => "$G\\searxng, $G\\ldr",
        'cap_nhat' => '2026-12-16',
    ],
    [
        'id' => 'docker-apps',
        'ten' => 'Ứng dụng chạy trong Docker (Open Notebook, OpenMAIC)',
        'nhom' => 'may-nha',
        'dung_de' => 'Open Notebook: sổ tay kiểu NotebookLM chạy cục bộ. OpenMAIC: lớp học AI nhiều agent.',
        'mo' => [
            ['Open Notebook', 'http://localhost:8502'],
            ['OpenMAIC', 'http://127.0.0.1:3000'],
        ],
        'bam' => [
            ['Docker Desktop', 'Mở Docker Desktop là các container tự chạy lại.'],
        ],
        'buoc' => [],
        'loi' => [
            ['Trang không mở', 'Mở Docker Desktop, chờ biểu tượng cá voi báo "running" rồi tải lại trang.'],
        ],
        'nguon' => 'Ghi chú dự án "2026-12-24GB-GPU"',
        'cap_nhat' => '2026-12-16',
    ],
    [
        'id' => 'thu-ky',
        'ten' => 'Thu Ký (nhật ký và lịch công việc)',
        'nhom' => 'web',
        'dung_de' => 'Ghi nhật ký công việc bằng một dòng tiếng Việt; trang tự xếp vào đúng ngày trên lịch và đúng loại (họp, thời hạn, dự án, đã làm).',
        'mo' => [
            ['Trang Thu Ký', 'https://hopviec.diemdanhsv.com/thu-ky/'],
        ],
        'bam' => [
            ['Nút "Thu Ký ↗" ở đầu trang Hộp việc, cạnh nút OPPM', 'Mở Thu Ký ngay trong thẻ đang xem.'],
            ['Nút "‹ Hộp việc" ở đầu trang Thu Ký', 'Quay lại Hộp việc.'],
        ],
        'buoc' => [
            'Bấm "Thu Ký ↗" ở đầu trang Hộp việc. Thu Ký có mật khẩu riêng, khác mật khẩu Hộp việc.',
            'Gõ một dòng, ví dụ "họp khoa 14h30 ngày mai" hoặc "hạn 30/12 nộp ma trận đề".',
            'Câu nào trang đoán không chắc thì nằm trong khay Cần xem lại; mở khay để sửa.',
        ],
        'loi' => [
            ['Bấm "Thu Ký ↗" mà báo không tìm thấy trang (404)', 'Thư mục Thu Ký trên Hostinger bị mất, thường do Hộp việc vừa được đưa lên lại. Nhờ Claude đưa Thu Ký lên lại; nhật ký nằm trong CSDL riêng nên không mất.'],
        ],
        'nguon' => 'https://github.com/Tuan-23880095/Thu-Ky (README.md)',
        'cap_nhat' => '2026-12-27',
    ],
    [
        'id' => 'hop-viec',
        'ten' => 'Hộp việc (trang này)',
        'nhom' => 'web',
        'dung_de' => 'Kho việc chung của thầy và đội AI: giao việc, duyệt kết quả, xem tiêu hao, giám sát máy nhà, điều khiển train.',
        'mo' => [
            ['Trang chính', 'https://hopviec.diemdanhsv.com/'],
            ['Thẳng tới Chờ duyệt', 'https://hopviec.diemdanhsv.com/#duyet'],
            ['Thẳng tới Hướng dẫn này', 'https://hopviec.diemdanhsv.com/#huong-dan'],
            ['Thẳng tới Sản phẩm (link các file đã làm xong)', 'https://hopviec.diemdanhsv.com/#san-pham'],
            ['Ma trận OPPM', 'https://hopviec.diemdanhsv.com/oppm.php'],
        ],
        'bam' => [],
        'buoc' => [
            'Mỗi mục trong trang Hướng dẫn có link riêng dạng #huong-dan-<tên mục>, ví dụ https://hopviec.diemdanhsv.com/#huong-dan-train.',
            'Nối AI mới vào Hộp việc: xem README của repo hop-viec, mục "Nối các AI vào cùng một kho" (cần MCP URL, không dán URL này lên chat công khai).',
        ],
        'loi' => [
            ['Quên mật khẩu đăng nhập', 'Xoá config.php trong thư mục hopviec-data trên Hostinger rồi chạy lại /setup.php (API key và MCP URL sẽ đổi, phải nối lại các AI).'],
        ],
        'nguon' => 'https://github.com/Tuan-23880095/hop-viec (README.md)',
        'cap_nhat' => '2026-12-16',
    ],
    [
        'id' => 'san-pham',
        'ten' => 'Sản phẩm đã làm xong lưu ở đâu (tab Sản phẩm)',
        'nhom' => 'web',
        'dung_de' => 'Xem nhanh link mọi file, thư mục Drive, Google Doc, PR mà agent đã nộp, để mở thẳng nơi lưu sản phẩm.',
        'mo' => [
            ['Tab Sản phẩm trên Hộp việc', 'https://hopviec.diemdanhsv.com/#san-pham'],
        ],
        'bam' => [
            ['Nút 📎 trên thẻ việc (tab Việc)', 'Mở link sản phẩm đầu tiên của việc đó. Nút +N mở tab Sản phẩm, cuộn tới việc đó để xem đủ các link.'],
            ['Link 📎 trong tab Sản phẩm', 'Mở nơi lưu (Drive, Docs, GitHub…) ở thẻ mới. "Chi tiết" mở việc trong bảng Việc.'],
        ],
        'buoc' => [
            'Mở tab Sản phẩm. Danh sách xếp việc mới cập nhật lên đầu.',
            'Lọc theo dự án, theo agent, hoặc gõ vài chữ tên việc vào ô tìm. Đánh dấu "chỉ việc đã duyệt Xong" để bỏ các việc còn chờ duyệt.',
            'Mỗi dòng gom link ở ô Sản phẩm (resultLink) và mọi đường dẫn http(s) agent ghi trong kết quả.',
        ],
        'loi' => [
            ['Việc đã xong mà không thấy trong tab Sản phẩm', 'Agent nộp kết quả không kèm link. Trả lại việc, ghi chú "nộp kèm link Drive của file", hoặc tự dán link vào ô Sản phẩm trong chi tiết việc.'],
            ['Bấm link báo không có quyền', 'File Drive chưa chia sẻ cho tài khoản đang mở. Mở bằng tài khoản dqtuan@hcmus.edu.vn hoặc chia sẻ lại file.'],
        ],
        'nguon' => 'https://github.com/Tuan-23880095/hop-viec (public_html/index.php, hàm renderSanPham)',
        'cap_nhat' => '2026-12-26',
    ],
    [
        'id' => 'du-phong-thu-cong',
        'ten' => 'Quy trình thủ công khi Claude và Antigravity hết hạn mức',
        'nhom' => 'web',
        'dung_de' => 'Giữ hệ thống chạy khi cả Claude lẫn Antigravity hết hạn mức: thầy giao thẳng cho Ba Sáu (GPU máy nhà), có phản biện, kiểm chéo bằng mô hình khác họ, rồi thầy duyệt hoặc trả lại — không việc nào nằm chờ.',
        'mo' => [
            ['Bảng "Quy trình thủ công" ở đầu tab Bàn làm việc', 'https://hopviec.diemdanhsv.com/'],
            ['Duyệt kết quả', 'https://hopviec.diemdanhsv.com/#duyet'],
        ],
        'bam' => [],
        'buoc' => [
            'Mở tab Bàn làm việc. Dòng trạng thái báo Claude / Anti / Ba Sáu; khi Claude và Anti đều hết hạn mức (hoặc chưa đăng nhập) dòng chuyển đỏ "nên dùng quy trình thủ công".',
            'Việc mới: điền Tên việc và Yêu cầu đầy đủ, tick "Hội đồng phản biện (Mega)" nếu cần soát kỹ, tick "Xuất A4 HTML" nếu cần bản in, bấm ⚡ Giao Ba Sáu làm ngay.',
            'Việc cũ đang chờ Claude/Anti: bấm "Chuyển … việc đang chờ của Claude/Anti sang Ba Sáu" — các việc được chuyển và giao ngay, mô tả ghi rõ [Dự phòng].',
            'Theo dõi ở thẻ Ba Sáu (đầu trang) và tab Giám sát. Việc [GPU] tự qua Ba Sáu tự kiểm; nếu Anti và Claude Code đều không kiểm cuối được thì gemma4:26b kiểm chéo, kết quả nộp Chờ duyệt có nhãn [DỰ PHÒNG].',
            'Đề trắc nghiệm: dán đề + đáp án vào ô "Kiểm đáp án" cùng tab để hai mô hình tự giải độc lập và so từng câu.',
            'Duyệt ở tab Chờ duyệt. Chưa đạt thì Trả lại kèm ghi chú cụ thể: Ba Sáu tự làm lại theo ghi chú, lặp đến khi đạt. Khi Claude có hạn mức lại, có thể bấm ⚡ Claude để Claude soát lại các việc [DỰ PHÒNG].',
        ],
        'loi' => [
            ['Ba Sáu báo "Mất kết nối máy nhà"', 'Máy nhà tắt/ngủ hoặc trạm giao ngay chưa chạy. Bật máy, đăng nhập Windows, chờ 1 phút.'],
            ['Ba Sáu không nhận việc khi thầy đang chơi Dota 2', 'Thợ GPU tự tạm dừng khi dota2.exe chạy; thoát game là nhận tiếp.'],
            ['Kết quả có chữ lạ [?] hoặc chỗ [CẦN KIỂM]', 'Mô hình cục bộ còn sót; trả lại kèm ghi chú hoặc sửa tay rồi duyệt.'],
        ],
        'nguon' => 'D:\\GPU-work\\tho-gpu\\QUY-TRINH.md; Project chat-claude-anti: claude/huong-dan/du-phong-thu-cong.md',
        'cap_nhat' => '2026-12-17',
    ],
    [
        'id' => 'man-hinh-dem-dien-thoai',
        'ten' => 'Màn hình đếm token trên điện thoại (trực tiếp, qua Meshnet)',
        'nhom' => 'may-nha',
        'dung_de' => 'Xem số token chạy trực tiếp trên điện thoại mà không phải mở điều khiển từ xa: Ba Sáu, Claude, Antigravity, trạng thái GPU (đang sinh chữ, đang train, GPU bận), hai card, lượt gọi vừa xong. Trang lấy số thẳng từ máy nhà mỗi 0,7 giây nên nhanh hơn tab Giám sát (tab đó chỉ nhận gói mỗi phút).',
        'mo' => [
            ['Trên điện thoại đã bật NordVPN Meshnet', 'http://100.66.49.244:11434/man-hinh'],
            ['Thử ngay trên máy nhà', 'http://127.0.0.1:11434/man-hinh'],
        ],
        'bam' => [
            ['C:\\Users\\Quoc_\\AppData\\Roaming\\Microsoft\\Windows\\Start Menu\\Programs\\Startup\\Tram dem Ollama.lnk', 'Chạy lại trạm đếm nếu trang không mở được. Không hiện cửa sổ nào.'],
            ['C:\\Users\\Quoc_\\AppData\\Roaming\\Microsoft\\Windows\\Start Menu\\Programs\\Startup\\Bo dem token.lnk', 'Chạy lại bộ đếm trên màn hình nếu ô Claude và Antigravity ghi "bộ đếm tắt".'],
        ],
        'buoc' => [
            'Trên điện thoại: mở NordVPN, bật Meshnet (cùng tài khoản với máy nhà).',
            'Mở Chrome, vào http://100.66.49.244:11434/man-hinh.',
            'Bấm ⋮ → "Thêm vào màn hình chính" để có biểu tượng mở như một ứng dụng.',
            'Chấm ở góc phải: xanh "trực tiếp" là đang nhận số; vàng hoặc đỏ "mất tín hiệu" là điện thoại không nối được máy nhà.',
            'Trang chỉ đọc số, không điều khiển được gì trên máy nhà.',
        ],
        'loi' => [
            ['Trang không mở được', 'Meshnet trên điện thoại chưa bật, hoặc máy nhà tắt/ngủ, hoặc trạm đếm chưa chạy (chạy lại lối tắt "Tram dem Ollama").'],
            ['Ô Claude, Antigravity ghi "bộ đếm tắt"', 'Cửa sổ "Bộ đếm token" trên máy nhà chưa chạy: hai số này do nó tính. Chạy lại lối tắt "Bo dem token".'],
            ['Số Ba Sáu khác số "Token ra" ở tab Giám sát', 'Trang này lấy số của bộ đếm trên màn hình (đọc cả nhật ký Ollama). Tab Giám sát chỉ thấy lượt gọi đi qua cổng 11434; script gọi thẳng cổng 11435 không vào sổ gọi.'],
            ['Màn hình điện thoại tự tắt', 'Trang không giữ được màn hình sáng. Tăng thời gian tắt màn hình trong cài đặt điện thoại khi cần theo dõi lâu.'],
        ],
        'nguon' => 'Project chat-claude-anti: claude/so-tay-dieu-hanh.md (việc 19); mã: C:\\Users\\Quoc_\\.tieu-hao\\man-hinh-dien-thoai.html, tram_dem_ollama.pyw (đường /man-hinh)',
        'cap_nhat' => '2026-12-28',
    ],
    [
        'id' => 'so-buoc-train',
        'ten' => 'Sổ bước cho script train tự viết (thí nghiệm TN-xx)',
        'nhom' => 'may-nha',
        'dung_de' => 'Script tự nạp mô hình rồi train (vd D:\\2026-Train-GPU\\experiments\\TN-xx\\run_tnxx.py) không qua Ollama, nên GPU chạy mà bộ đếm token im. Thêm một dòng vào script thì tab Giám sát và bộ đếm trên màn hình hiện đủ bước, loss, giây mỗi bước, token đã học.',
        'mo' => [
            ['Tab Giám sát, khung "Huấn luyện mô hình (train) trên GPU"', 'https://hopviec.diemdanhsv.com/'],
            ['Số thô trên máy nhà', 'http://127.0.0.1:11499/train'],
        ],
        'bam' => [
            ['D:\\2026-Train-GPU\\cong-cu\\so_buoc.py', 'Không bấm: đây là mã sổ bước, đã nối sẵn vào môi trường train nên script chỉ cần import.'],
            ['D:\\2026-Train-GPU\\cong-cu\\thu_so_buoc.py', 'Lượt thử 6 bước trên card 1 (khoảng 30 giây, không lưu gì), chạy bằng D:\\2026-12-Mohinh24 GPU\\venvs\\train\\Scripts\\python.exe. Sau khi chạy sẽ có một lượt tên THU-so-buoc trong bảng lượt train.'],
        ],
        'buoc' => [
            'Ở đầu script train, sau dòng đặt CUDA_VISIBLE_DEVICES và trước khi import transformers, thêm: import so_buoc; so_buoc.tu_dong("TN-21", mo_ta="tên thí nghiệm", tong_buoc=120). Không biết tổng số bước thì bỏ tong_buoc.',
            'Chạy script như bình thường. Không cần gọi gì thêm: sổ tự ghi mỗi lần optimizer.step() và tự ghi "xong" hoặc "lỗi" khi script kết thúc.',
            'Xem: khung Ba Sáu của bộ đếm ghi "Đang TRAIN: TN-21 · bước …"; tab Giám sát hiện lượt đó với cột Nguồn sổ là "script riêng".',
            'Muốn ghi số đo cuối vào sổ: so_buoc.ket_qua(math_pct=..., forgetting=...).',
            'Quy tắc này đã ghi ở cuối D:\\2026-Train-GPU\\experiments\\KE_HOACH_THI_NGHIEM.md để Antigravity thêm dòng đó vào thí nghiệm từ TN-21.',
        ],
        'loi' => [
            ['Bảng "Chương trình đang tính toán trên GPU" ghi "script riêng chưa mở sổ bước"', 'Script đó chưa có dòng so_buoc.tu_dong(...): thêm vào rồi chạy lại ở lần sau. Lượt đang chạy thì không thêm được.'],
            ['Script báo No module named so_buoc', 'Script không chạy bằng môi trường train. Chạy bằng D:\\2026-12-Mohinh24 GPU\\venvs\\train\\Scripts\\python.exe, hoặc kiểm tệp so_buoc_tuan.pth còn trong D:\\2026-12-Mohinh24 GPU\\venvs\\train\\Lib\\site-packages.'],
            ['Cột Token học bằng 0', 'Mô hình không nạp bằng from_pretrained của transformers, hoặc dòng tu_dong đặt sau khi đã nạp mô hình: chuyển dòng đó lên đầu script.'],
            ['Lượt ghi "mất tin"', 'Script bị tắt ngang (đóng cửa sổ, mất điện) nên không kịp ghi kết thúc. Sổ vẫn giữ các bước đã chạy.'],
        ],
        'nguon' => 'Project chat-claude-anti: claude/so-tay-dieu-hanh.md (việc 18); mã: D:\\2026-Train-GPU\\cong-cu\\so_buoc.py, C:\\Users\\Quoc_\\.tieu-hao\\theo_doi_train.py',
        'cap_nhat' => '2026-12-27',
    ],
    [
        'id' => 'giam-sat-langfuse',
        'ten' => 'Giám sát mô hình cục bộ (tab Giám sát, sổ gọi, Langfuse)',
        'nhom' => 'may-nha',
        'dung_de' => 'Xem mọi lượt gọi Ollama trên máy nhà: ai gọi (tên script), việc nào, model, token, thời gian, lỗi; Langfuse lưu thêm nội dung hỏi/đáp để thanh tra, chấm điểm. Khung "Nhiệt độ & phần cứng máy nhà" hiện nhiệt độ, quạt, tải, công suất của CPU, 2 GPU, mainboard, RAM, ổ đĩa (từ LibreHardwareMonitor).',
        'mo' => [
            ['Tab Giám sát trên Hộp việc (số liệu, cập nhật mỗi phút)', 'https://hopviec.diemdanhsv.com/'],
            ['Sổ gọi ngay trên máy nhà', 'http://127.0.0.1:11499/bang'],
            ['Langfuse trên máy nhà (đăng nhập dqtuan@hcmus.edu.vn, mật khẩu trong D:\\lf\\langfuse\\.env)', 'http://localhost:3100'],
        ],
        'bam' => [
            ['D:\\lf\\langfuse\\TAT-LANGFUSE.bat', 'Bấm trước khi chơi game: giải phóng 8–16 GB RAM. Dữ liệu vẫn giữ. Langfuse tự bật lại mỗi khi Docker Desktop khởi động.'],
            ['D:\\lf\\langfuse\\BAT-LANGFUSE.bat', 'Bật lại Langfuse và mở trang 3100.'],
        ],
        'buoc' => [
            'Tab Giám sát: bảng theo model / agent / ngày / việc trong 7 ngày và 30 lượt gần nhất; quá 5 phút không có gói mới thì báo mất kết nối máy nhà.',
            'Bảng "Chương trình đang tính toán trên GPU" (trong khung train): trạm đếm hỏi nvidia-smi mỗi phút xem chương trình nào đang tính trên từng card. Ô "Đang sinh chữ" ghi "không (GPU bận: tên script)" khi có script riêng. Trên máy nhà, khung Ba Sáu của bộ đếm ghi "GPU bận (không qua Ollama): …" thay cho "Nghỉ".',
            'Cột "Suy nghĩ": phần token ra mà mô hình dùng để suy nghĩ trước khi trả lời. Số này đã nằm trong "Token ra", không cộng thêm. Dấu – là lượt gọi trước 17:13 ngày 27/12/2026, khi trạm chưa tách. Ollama chỉ báo tổng token ra, nên trạm chia theo tỉ lệ số mẩu suy nghĩ; mô hình viết suy nghĩ lẫn trong câu trả lời (thẻ think) thì không tách được, cột ghi 0.',
            'Khung "Huấn luyện mô hình (train) trên GPU": khi GPU bận train thì ô Lượt gọi, Token ra đứng yên (train không qua Ollama); xem khung này để biết lượt train nào đang chạy, bước mấy, loss, giây mỗi bước, còn bao lâu, token đã học, và bảng các lượt train gần đây.',
            'Cột agent tự lấy tên script đang gọi Ollama (vd tho-gpu, ban-lam-viec, chay_gepa); script muốn ghi rõ hơn thì gửi header X-Agent và X-Viec.',
            'Langfuse: mỗi lượt gọi là một trace; phiên (session) = mã việc Hộp việc, nên lọc theo việc để xem toàn bộ hỏi/đáp của việc đó.',
            'Lần đầu đăng nhập Langfuse nên đổi mật khẩu (Settings của tài khoản).',
        ],
        'loi' => [
            ['Tab Giám sát báo mất kết nối', 'Trạm đếm Ollama trên máy nhà không chạy: chạy lại lối tắt "Tram dem Ollama" trong shell:startup hoặc khởi động lại máy.'],
            ['Khung Nhiệt độ báo "Không đọc được LibreHardwareMonitor"', 'LibreHardwareMonitor chưa chạy hoặc tắt máy chủ web: mở LibreHardwareMonitor (tác vụ "LibreHardwareMonitor (bo dem token)" tự chạy khi đăng nhập), bật Options → Remote Web Server cổng 8085.'],
            ['GPU chạy mà Lượt gọi, Token ra không tăng', 'Có chương trình dùng GPU không qua Ollama nên không có token để đếm. Xem khung "Huấn luyện mô hình (train) trên GPU": nếu là lượt train của công cụ điều khiển thì có bước, loss; nếu là script riêng (vd thí nghiệm D:\\2026-Train-GPU\\experiments\\TN-xx) thì bảng "Chương trình đang tính toán trên GPU" ghi tên script, card, giờ bắt đầu. Bảng trống mà GPU vẫn nhấp nháy 0–3% là do card 0 vẽ cửa sổ Windows.'],
            ['Khung train báo "Trạm đếm chưa gửi tiến độ train"', 'Trạm đếm đang chạy bản cũ hoặc thiếu tệp C:\\Users\\Quoc_\\.tieu-hao\\theo_doi_train.py: chạy lại lối tắt "Tram dem Ollama" trong shell:startup.'],
            ['Khung train báo "mất tin"', 'Lượt train ghi là đang chạy nhưng quá 10 phút không cập nhật: mở D:\\2026-12-Mohinh24 GPU\\dieu-khien-train\\DIEU-KHIEN.bat, chọn việc đó, bấm Kiểm tra.'],
            ['Langfuse không mở được trang 3100', 'Docker Desktop chưa chạy hoặc Langfuse đã tắt: mở Docker Desktop rồi bấm BAT-LANGFUSE.bat.'],
        ],
        'nguon' => 'Project chat-claude-anti: claude/so-tay-dieu-hanh.md (việc 9, 11); mã trạm: C:\\Users\\Quoc_\\.tieu-hao\\tram_dem_ollama.pyw',
        'cap_nhat' => '2026-12-27',
    ],
    [
        'id' => 'ba-sau-offline',
        'ten' => 'Ba Sáu offline (trợ lý điều khiển máy nhà, 0 token)',
        'nhom' => 'may-nha',
        'dung_de' => 'Giao việc thao tác ngắn trên máy nhà (tìm, đọc, tóm tắt, xếp/đổi tên/chuyển file, tạo file, mở app, xem máy) cho mô hình cục bộ trên 2×RTX 3060, không tốn token Claude.',
        'mo' => [
            ['Tab Ba Sáu offline (trò chuyện, hộp hỏi Có/Không ngay trên trang)', 'https://hopviec.diemdanhsv.com/#ba-sau-offline'],
            ['Hộp việc: Giao cho = "Ba Sáu offline (GPU, 0 token)" hoặc bấm ⚡ Ba Sáu offline trên thẻ việc', 'https://hopviec.diemdanhsv.com/'],
        ],
        'bam' => [
            ["$G\\ba-sau-offline\\ba_sau_offline.pyw", 'Cửa sổ trò chuyện trên máy nhà (lối tắt "Ba Sáu offline" ngoài Desktop): gõ việc, Enter; việc rủi ro hiện hộp hỏi Có/Không.'],
            ["$G\\ba-sau-offline\\tram_hop_viec.pyw", 'Trạm nhận việc từ Hộp việc, tự chạy khi đăng nhập Windows (shell:startup → "Tram Ba Sau offline"). Chỉ mở tay khi đèn trạng thái báo mất kết nối.'],
        ],
        'buoc' => [
            'Làm ngay: mở tab Ba Sáu offline, gõ việc, Enter. Việc rủi ro hiện hộp hỏi Có/Không trên trang; còn việc thì bấm Tiếp 5 bước.',
            'Giao để làm sau: tạo việc, Giao cho = Ba Sáu offline (hoặc bấm ⚡ Ba Sáu offline để làm ngay). Mô tả ghi rõ thư mục / file cần làm.',
            'Trạm nhận trong khoảng 10–60 giây, làm tối đa 3 giai đoạn × 5 bước trên GPU, rồi nộp Chờ duyệt theo khuôn KẾT QUẢ / VẤN ĐỀ / CẦN QUYẾT ĐỊNH.',
            'Việc từ Hộp việc không có người bấm đồng ý nên ghi đè, xoá, chạy lệnh, dừng tiến trình bị trạm tự từ chối và ghi vào CẦN QUYẾT ĐỊNH; muốn làm phần đó thì mở cửa sổ Ba Sáu offline trên máy.',
            'Thao tác chuyển/tạo file hoàn tác được bằng nút ↶ Hoàn tác trong cửa sổ Ba Sáu offline. Việc khó, dài vẫn giao Claude.',
        ],
        'loi' => [
            ['Đèn Ba Sáu offline báo "Mất kết nối máy nhà"', 'Trạm không chạy: bấm tram_hop_viec.pyw (hoặc Kho ứng dụng → Trạm Hộp việc của Ba Sáu offline).'],
            ['Việc nằm ở Mới mãi không ai nhận', 'Thợ GPU đang chạy việc [GPU] nên trạm chờ để khỏi tranh GPU; xem tab Giám sát hoặc cửa sổ "Ollama đang làm gì".'],
            ['Việc chuyển sang Bị chặn', 'Trạm gặp lỗi: xem dòng [Ba Sáu offline lỗi …] cuối mô tả và tram-hop-viec.log trong thư mục ba-sau-offline.'],
        ],
        'nguon' => "Nhật ký từng việc: $G\\ba-sau-offline\\viec\\<mã việc>\\nhat-ky.md; công cụ và vùng cấm: $G\\ba-sau-offline\\cong_cu.py",
        'cap_nhat' => '2026-12-20',
    ],
];
