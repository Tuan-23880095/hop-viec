<?php
// Kiểm tra khung Huấn luyện (train) của tab Giám sát: php tests/giam_sat_train_test.php
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/hv-gt-' . bin2hex(random_bytes(4)); mkdir($dir);
$env = array_merge(getenv(), ['HV_DATA_DIR' => $dir]); $goc = 'http://127.0.0.1:8097/';
$p = proc_open(['php', '-S', '127.0.0.1:8097', '-t', __DIR__ . '/../public_html'], [['file','/dev/null','r'], ['file','/dev/null','w'], ['file',"$dir/php.log",'w']], $ong, null, $env);
register_shutdown_function(fn() => proc_terminate($p)); sleep(1);
file_put_contents("$dir/config.php", "<?php return ['ui_password'=>'mat-khau-thu','api_key'=>'khoa-thu','mcp_token'=>'mathu'];");
$hong = 0;
function goi(string $u, ?array $b = null, bool $cookie = true): array {
    global $goc, $dir; $c = curl_init($goc . $u);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json']] + ($cookie ? [CURLOPT_COOKIEJAR => "$dir/ck", CURLOPT_COOKIEFILE => "$dir/ck"] : []));
    if ($b !== null) curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($b));
    $r = (string)curl_exec($c); $ma = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$ma, json_decode($r, true), $r];
}
function dung(string $ten, bool $ok, mixed $thay = null): void { global $hong; echo ($ok ? 'ok    ' : 'HỎNG  ') . $ten . ($ok ? '' : ' → ' . json_encode($thay, JSON_UNESCAPED_UNICODE)) . "\n"; if (!$ok) $hong++; }

$tr = ['luc' => '2026-12-27 10:15:52', 'xem' => 'cv7991-train-14b-v7',
    'dang' => ['ten' => 'cv7991-train-14b-v7', 'tinh_trang' => 'dang_chay', 'buoc' => 47, 'tong_buoc' => 81, 'loss' => 0.223, 'giay_buoc' => 24.0, 'con_phut' => 14],
    'chi_tiet' => ['nguon' => 'so-buoc', 'buoc' => [['luc' => '2026-12-27 10:15:51', 'buoc' => 47, 'tong' => 81, 'giay' => 24.1, 'mau' => 8, 'token' => 5120, 'loss' => 0.223]], 'su_kien' => []],
    'luot' => [['ten' => 'cv7991-train-14b-v7', 'tinh_trang' => 'dang_chay', 'buoc' => 47, 'tong_buoc' => 81]], 'su_kien' => [],
    'gpu' => ['luc' => '2026-12-27 19:38:00', 'card' => [['i' => 1, 'tai' => 26.0, 'vram_gb' => 8.8, 'vram_tong_gb' => 12.0, 'w' => 81]], 'tien_trinh' => [['pid' => 10060, 'card' => [1], 'ten' => 'TN-11/run_tn11.py', 'loai' => 'khac', 'bat_dau' => '2026-12-27 19:37:04', 'phut' => 1.0]]]];
$gui = fn(array $goi) => goi('mcp.php?token=mathu', ['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/call','params'=>['name'=>'giam_sat_gui','arguments'=>['actor'=>'tram-dem','goi'=>$goi]]], false)[1];
$r = $gui(['dem' => ['luot' => 1], 'train' => $tr, 'la' => ['x' => 1]]);
dung('trạm gửi gói có tiến độ train', empty($r['result']['isError']) && !isset($r['error']), $r);
goi('api.php?action=login', ['password' => 'mat-khau-thu']);
$g = goi('api.php?action=giam_sat')[1];
dung('trang đọc lại đủ tiến độ train', ($g['goi']['train'] ?? null) == $tr, $g['goi']['train'] ?? null);
dung('khoá lạ vẫn bị bỏ', !isset($g['goi']['la']), array_keys($g['goi'] ?? []));
$html = goi('index.php')[2];
dung('giao diện có khung train', str_contains($html, 'id="gs-train-buoc"') && str_contains($html, 'function renderTrain') && str_contains($html, 'renderTrain(goi.train,d)'));
dung('giao diện có cột Suy nghĩ', substr_count($html, '${gsN(r.nghi)}') === 2 && str_contains($html, 'Trong đó suy nghĩ'));
dung('giao diện có bảng chương trình dùng GPU', str_contains($html, 'id="gs-train-gpu"') && str_contains($html, 'function renderGpuViec') && str_contains($html, 'function gpuBan'));
echo $hong ? "\n$hong lỗi\n" : "\nTất cả đạt\n"; exit($hong ? 1 : 0);
