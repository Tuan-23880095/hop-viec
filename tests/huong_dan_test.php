<?php
// Kiểm tra trang Hướng dẫn chung: php tests/huong_dan_test.php
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/hv-hd-' . bin2hex(random_bytes(4)); mkdir($dir);
$env = array_merge(getenv(), ['HV_DATA_DIR' => $dir]); $goc = 'http://127.0.0.1:8098/';
$p = proc_open(['php', '-S', '127.0.0.1:8098', '-t', __DIR__ . '/../public_html'], [['file','/dev/null','r'], ['file','/dev/null','w'], ['file',"$dir/php.log",'w']], $ong, null, $env);
register_shutdown_function(fn() => proc_terminate($p)); sleep(1);
file_put_contents("$dir/config.php", "<?php return ['ui_password'=>'mat-khau-thu','api_key'=>'khoa-thu','mcp_token'=>'mathu'];");
$hong = 0;
function goi(string $u, ?array $b = null, array $h = []): array {
    global $goc, $dir; $c = curl_init($goc . $u);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $h), CURLOPT_COOKIEJAR => "$dir/ck", CURLOPT_COOKIEFILE => "$dir/ck"]);
    if ($b !== null) curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($b));
    $r = (string)curl_exec($c); $ma = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$ma, json_decode($r, true), $r];
}
function dung(string $ten, bool $ok, mixed $thay = null): void { global $hong; echo ($ok ? 'ok    ' : 'HỎNG  ') . $ten . ($ok ? '' : ' → ' . json_encode($thay, JSON_UNESCAPED_UNICODE)) . "\n"; if (!$ok) $hong++; }

dung('chưa đăng nhập thì không xem được', goi('api.php?action=huong_dan')[0] === 401);
$r = goi('huong_dan.php'); dung('mở thẳng tệp dữ liệu thì 404, không lộ nội dung', $r[0] === 404 && $r[2] === '', $r[0]);
dung('agent có API key đọc được', goi('api.php?action=huong_dan', null, ['X-Api-Key: khoa-thu'])[0] === 200);
goi('api.php?action=login', ['password' => 'mat-khau-thu']);
[$ma, $ds, $tho] = goi('api.php?action=huong_dan');
dung('đăng nhập thì đọc được danh sách', $ma === 200 && is_array($ds) && count($ds) > 0, $tho);
$ids = [];
foreach ((array)$ds as $m) {
    $ten = $m['id'] ?? '?';
    foreach (['id','ten','nhom','dung_de','mo','bam','buoc','loi','nguon','cap_nhat'] as $k) if (!array_key_exists($k, $m)) dung("mục $ten có trường $k", false, $m);
    dung("mục $ten: id hợp lệ", (bool)preg_match('/^[a-z0-9-]+$/', (string)$ten));
    dung("mục $ten: nhóm hợp lệ", in_array($m['nhom'] ?? '', ['web','may-nha','dien-thoai','nen-tang'], true), $m['nhom'] ?? null);
    dung("mục $ten: ngày cập nhật YYYY-MM-DD", (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($m['cap_nhat'] ?? '')));
    foreach (['mo','bam','loi'] as $k) foreach ((array)($m[$k] ?? []) as $cap) if (!is_array($cap) || count($cap) !== 2) dung("mục $ten: $k là cặp [a, b]", false, $cap);
    $ids[] = $ten;
}
dung('id không trùng', count($ids) === count(array_unique($ids)), $ids);
dung('có mục Train', in_array('train', $ids, true));
dung('không lộ mã bí mật (token=, api key)', !preg_match('/token=|mcp\.php\?|sk-ant-|AIza/i', $tho));
$html = goi('index.php')[2];
dung('giao diện có tab Hướng dẫn', str_contains($html, 'data-tab="huongdan"') && str_contains($html, 'id="sec-huongdan"'));
echo $hong ? "\n$hong lỗi\n" : "\nTất cả đạt\n"; exit($hong ? 1 : 0);
