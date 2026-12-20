<?php
// Kiểm tra khung Nhiệt độ & phần cứng máy nhà (tab Giám sát): php tests/phan_cung_test.php
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/hv-pc-' . bin2hex(random_bytes(4)); mkdir($dir);
$env = array_merge(getenv(), ['HV_DATA_DIR' => $dir]); $goc = 'http://127.0.0.1:8096/';
$p = proc_open(['php', '-S', '127.0.0.1:8096', '-t', __DIR__ . '/../public_html'], [['file','/dev/null','r'], ['file','/dev/null','w'], ['file',"$dir/php.log",'w']], $ong, null, $env);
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

$pc = ['luc' => '2026-12-20T15:20:00+07:00', 'nguon' => 'LibreHardwareMonitor', 'thiet_bi' => [
    ['ten' => '12th Gen Intel Core i5-12400', 'loai' => 'cpu', 'cb' => [['t' => 'CPU Package', 'k' => 'nhiet', 'v' => 43.0, 'dv' => '°C', 'max' => 54.0, 'm' => '']]],
    ['ten' => 'NVIDIA GeForce RTX 3060 (GPU 0)', 'loai' => 'gpu', 'cb' => [['t' => 'GPU Hot Spot', 'k' => 'nhiet', 'v' => 92.0, 'dv' => '°C', 'max' => 95.0, 'm' => 'nong']]],
]];
$r = goi('mcp.php?token=mathu', ['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/call','params'=>['name'=>'giam_sat_gui','arguments'=>['actor'=>'tram-dem','goi'=>['dem'=>['luot'=>1],'may'=>['ten'=>'QUOC_TUAN','phan_cung'=>$pc]]]]], false)[1];
dung('trạm gửi gói có phần cứng', empty($r['result']['isError']) && !isset($r['error']), $r);
goi('api.php?action=login', ['password' => 'mat-khau-thu']);
$g = goi('api.php?action=giam_sat')[1];
dung('trang đọc lại đủ số đo phần cứng', ($g['goi']['may']['phan_cung'] ?? null) == $pc, $g['goi']['may'] ?? null);
$html = goi('index.php')[2];
dung('giao diện có khung Nhiệt độ', str_contains($html, 'id="gs-pc"') && str_contains($html, 'function renderPhanCung'));
echo $hong ? "\n$hong lỗi\n" : "\nTất cả đạt\n"; exit($hong ? 1 : 0);
