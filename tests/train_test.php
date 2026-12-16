<?php
// Kiểm tra tab Train từ đầu đến cuối trên máy chủ PHP tạm: php tests/train_test.php
// Dùng thư mục dữ liệu riêng trong /tmp, không đụng dữ liệu thật.
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/hv-test-' . bin2hex(random_bytes(4)); mkdir($dir);
$env = array_merge(getenv(), ['HV_DATA_DIR' => $dir]); $goc = 'http://127.0.0.1:8099/';
$p = proc_open(['php', '-S', '127.0.0.1:8099', '-t', __DIR__ . '/../public_html'], [['file','/dev/null','r'], ['file','/dev/null','w'], ['file',"$dir/php.log",'w']], $ong, null, $env);
register_shutdown_function(fn() => proc_terminate($p)); sleep(1);
$hong = 0;
function goi(string $u, ?array $b = null, array $h = [], bool $cookie = true): array {
    global $goc, $dir; $c = curl_init($goc . $u);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $h)] + ($cookie ? [CURLOPT_COOKIEJAR => "$dir/ck", CURLOPT_COOKIEFILE => "$dir/ck"] : []));
    if ($b !== null) curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($b));
    $r = (string)curl_exec($c); $ma = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$ma, json_decode($r, true), $r];
}
function dung(string $ten, bool $ok, mixed $thay = null): void { global $hong; echo ($ok ? 'ok    ' : 'HỎNG  ') . $ten . ($ok ? '' : ' → ' . json_encode($thay, JSON_UNESCAPED_UNICODE)) . "\n"; if (!$ok) { $hong++; if (getenv('GITHUB_ACTIONS')) echo '::error title=' . $ten . '::' . str_replace(["\r","\n"], ' ', mb_substr((string)json_encode($thay, JSON_UNESCAPED_UNICODE), 0, 600)) . "\n"; } }
file_put_contents("$dir/config.php", "<?php return ['ui_password'=>'mat-khau-thu','api_key'=>'khoa-thu','mcp_token'=>'mathu'];");
function tram(array $tt, array $kq = [], string $actor = 'tram-train'): array {
    $r = goi('mcp.php?token=mathu', ['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/call','params'=>['name'=>'tram_train','arguments'=>['actor'=>$actor,'trang_thai'=>$tt,'ket_qua'=>$kq]]], [], false)[1]['result'] ?? [];
    return ['loi' => !empty($r['isError']), 'd' => json_decode($r['content'][0]['text'] ?? '', true)];
}
function db(): PDO { global $dir; return new PDO("sqlite:$dir/hopviec.sqlite"); }
$tt = ['viec' => [['ten' => 'thu', 'mo_ta' => 'Việc thử', 'tinh_trang' => 'tam_dung']], 'ollama' => true, 'gpu' => []];

dung('chưa đăng nhập thì không xem được', goi('api.php?action=train')[0] === 401);
dung('API key của agent không gửi được lệnh', goi('api.php?action=train', ['lenh'=>'chay','viec'=>'thu'], ['X-Api-Key: khoa-thu'], false)[0] === 403);
dung('đăng nhập', goi('api.php?action=login', ['password'=>'mat-khau-thu'])[0] === 200);
$r = goi('api.php?action=train'); dung('chưa có trạm: báo chưa kết nối', $r[0] === 200 && $r[1]['ket_noi'] === false, $r[2]);
dung('máy tắt thì không nhận lệnh', goi('api.php?action=train', ['lenh'=>'chay','viec'=>'thu'])[0] === 500);
dung('agent khác không lấy được lệnh', tram($tt, [], 'claude')['loi']);
$r = tram($tt); dung('trạm báo nhịp, chưa có lệnh', $r['d']['lenh'] === [] && $r['d']['dang_xem'] === true, $r);
$r = goi('api.php?action=train'); dung('trang thấy máy nhà và việc', $r[1]['ket_noi'] === true && $r[1]['tram']['viec'][0]['ten'] === 'thu', $r[2]);
dung('lệnh lạ bị từ chối', goi('api.php?action=train', ['lenh'=>'rm -rf','viec'=>'thu'])[0] === 500);
dung('việc lạ bị từ chối', goi('api.php?action=train', ['lenh'=>'chay','viec'=>'../x'])[0] === 500);
dung('gửi lệnh chạy', goi('api.php?action=train', ['lenh'=>'chay','viec'=>'thu','dong_y'=>true])[1]['lenh'][0]['trang_thai'] === 'cho');
dung('bấm lặp bị chặn', goi('api.php?action=train', ['lenh'=>'chay','viec'=>'thu'])[0] === 500);
$l = tram($tt)['d']['lenh']; dung('trạm nhận đúng lệnh', count($l) === 1 && $l[0]['lenh'] === 'chay' && $l[0]['viec'] === 'thu' && $l[0]['dong_y'] === true, $l);
dung('mỗi lệnh chỉ giao một lần', tram($tt)['d']['lenh'] === []);
tram($tt, [['id' => $l[0]['id'], 'ok' => true, 'thong_bao' => 'Nối từ bước 21']]);
$r = goi('api.php?action=train')[1]['lenh'][0]; dung('trang thấy kết quả', $r['trang_thai'] === 'xong' && $r['ket_qua'] === 'Nối từ bước 21', $r);
goi('api.php?action=train', ['lenh'=>'tat_ollama','viec'=>'thu']); db()->exec("UPDATE lenh_train SET tao_luc = tao_luc - 200 WHERE trang_thai='cho'");
dung('lệnh để lâu không được giao nữa', tram($tt)['d']['lenh'] === []);
$r = array_column(goi('api.php?action=train')[1]['lenh'], 'trang_thai', 'lenh'); dung('lệnh để lâu ghi là hết hạn', ($r['tat_ollama'] ?? '') === 'het_han', $r); // lệnh bị lùi giờ nên không còn đứng đầu
db()->exec("UPDATE settings SET value = json_set(value,'$.luc', strftime('%s','now') - 200) WHERE key='train_tram'");
dung('mất nhịp thì báo máy chưa kết nối', goi('api.php?action=train')[1]['ket_noi'] === false);
dung('việc cũ của trang vẫn chạy', goi('api.php?action=overview')[0] === 200 && goi('index.php')[0] === 200);
$nk = (string)file_get_contents("$dir/php.log"); dung('PHP không cảnh báo', !preg_match('/Warning|Deprecated|Fatal|Notice/', $nk), $nk);
echo $hong ? "$hong mục hỏng\n" : "Tất cả đều đạt\n"; exit($hong ? 1 : 0);
