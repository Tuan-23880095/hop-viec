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
        'id' => 'hop-viec',
        'ten' => 'Hộp việc (trang này)',
        'nhom' => 'web',
        'dung_de' => 'Kho việc chung của thầy và đội AI: giao việc, duyệt kết quả, xem tiêu hao, giám sát máy nhà, điều khiển train.',
        'mo' => [
            ['Trang chính', 'https://hopviec.diemdanhsv.com/'],
            ['Thẳng tới Chờ duyệt', 'https://hopviec.diemdanhsv.com/#duyet'],
            ['Thẳng tới Hướng dẫn này', 'https://hopviec.diemdanhsv.com/#huong-dan'],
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
];
