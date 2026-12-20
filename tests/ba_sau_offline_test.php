<?php
// Kiểm tra tab Ba Sáu offline và agent ba-sau-offline từ đầu đến cuối: php tests/ba_sau_offline_test.php
// Dùng thư mục dữ liệu riêng trong /tmp, không đụng dữ liệu thật.
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/hv-bso-' . bin2hex(random_bytes(4)); mkdir($dir);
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
function mcp(string $ten, array $a): array {
    $r = goi('mcp.php?token=mathu', ['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/call','params'=>['name'=>$ten,'arguments'=>$a]], false)[1] ?? [];
    $txt = $r['result']['content'][0]['text'] ?? ''; return ['loi' => !empty($r['result']['isError']) || isset($r['error']), 'kq' => json_decode($txt, true) ?? $txt];
}
function dung(string $ten, bool $ok, mixed $thay = null): void { global $hong; echo ($ok ? 'ok    ' : 'HỎNG  ') . $ten . ($ok ? '' : ' → ' . json_encode($thay, JSON_UNESCAPED_UNICODE)) . "\n"; if (!$ok) $hong++; }

dung('chưa đăng nhập thì không gửi được lệnh', goi('api.php?action=bso_gui', ['lenh'=>'gui','thamSo'=>['viec'=>'x']])[0] === 401);
goi('api.php?action=login', ['password' => 'mat-khau-thu']);
[$ma, $x] = goi('api.php?action=bso_xem&sau=0');
dung('xem lúc đầu: trống, trạm chưa kết nối', $ma === 200 && $x['tin'] === [] && $x['tram']['trucTuyen'] === false, $x);
dung('lệnh lạ bị từ chối', goi('api.php?action=bso_gui', ['lenh'=>'chay_lenh_tuy_y','thamSo'=>[]])[0] >= 400);
dung('gửi việc rỗng bị từ chối', goi('api.php?action=bso_gui', ['lenh'=>'gui','thamSo'=>['viec'=>'  ']])[0] >= 400);
dung('gửi việc', goi('api.php?action=bso_gui', ['lenh'=>'gui','thamSo'=>['viec'=>'Máy đang thế nào?','nghiKy'=>true,'la'=>'bỏ']])[0] === 200);
$x = goi('api.php?action=bso_xem&sau=0')[1];
dung('dòng của thầy hiện ngay', count($x['tin']) === 1 && $x['tin'][0]['loai'] === 'thay', $x['tin']);
$l = mcp('bso_lay', []);
$lenh = $l['kq']['lenh'] ?? [];
dung('trạm lấy được lệnh gui, chỉ giữ tham số hợp lệ', !$l['loi'] && count($lenh) === 1 && $lenh[0]['lenh'] === 'gui' && $lenh[0]['thamSo'] === ['viec'=>'Máy đang thế nào?','nghiKy'=>true,'canThan'=>false], $l);
dung('trang đang mở thì nhanh=true', ($l['kq']['nhanh'] ?? null) === true, $l);
dung('lấy lần hai không trùng lệnh', (mcp('bso_lay', [])['kq']['lenh'] ?? null) === []);
$b = mcp('bso_bao', ['tin'=>[['loai'=>'buoc','noiDung'=>'Bước 1 · trang_thai_may()'],['loai'=>'xau','noiDung'=>'loại lạ']],'tt'=>['trangThai'=>'hoi','cauHoi'=>'Xoá file X?']]);
dung('trạm báo diễn biến', !$b['loi'], $b);
$x2 = goi('api.php?action=bso_xem&sau=' . $x['tin'][0]['id'])[1];
dung('trang thấy 2 dòng mới, loại lạ thành he', count($x2['tin']) === 2 && $x2['tin'][1]['loai'] === 'he', $x2['tin']);
dung('trang thấy câu hỏi xin phép và trạm đang kết nối', $x2['tt']['trangThai'] === 'hoi' && $x2['tt']['cauHoi'] === 'Xoá file X?' && $x2['tram']['trucTuyen'] === true, $x2);
goi('api.php?action=bso_gui', ['lenh'=>'tra_loi','thamSo'=>['co'=>true]]);
$l = mcp('bso_lay', [])['kq']['lenh'] ?? [];
dung('trạm nhận câu trả lời Có', count($l) === 1 && $l[0]['lenh'] === 'tra_loi' && $l[0]['thamSo'] === ['co'=>true], $l);
goi('api.php?action=bso_gui', ['lenh'=>'moi','thamSo'=>[]]);
dung('việc mới thì xoá nhật ký', goi('api.php?action=bso_xem&sau=0')[1]['tin'] === []);
// agent ba-sau-offline trên Hộp việc
[$ma, $t] = goi('api.php?action=tasks', ['title'=>'Thử ba-sau-offline','who'=>'ba-sau-offline']);
dung('tạo việc giao cho ba-sau-offline', $ma === 201 && ($t['who'] ?? '') === 'ba-sau-offline', $t);
$g = mcp('giao_ngay', ['id'=>$t['id'] ?? '', 'who'=>'ba-sau-offline']);
dung('giao ngay cho ba-sau-offline', !$g['loi'], $g);
$n = mcp('nhip_tim', ['actor'=>'thu','agents'=>[['who'=>'ba-sau-offline','state'=>'ranh']]]);
dung('nhịp tim trả hàng chờ của ba-sau-offline', count($n['kq']['hang_doi']['ba-sau-offline'] ?? []) === 1, $n);
$ag = array_column(goi('api.php?action=agents')[1]['agents'] ?? [], 'state', 'who');
dung('đèn trạng thái có ba-sau-offline (rảnh)', ($ag['ba-sau-offline'] ?? '') === 'ranh', $ag);
$html = goi('index.php')[2];
dung('giao diện có tab Ba Sáu offline', str_contains($html, 'data-tab="bso"') && str_contains($html, 'id="sec-bso"') && str_contains($html, '"ba-sau-offline","Ba Sáu offline"'));
echo $hong ? "\n$hong lỗi\n" : "\nTất cả đạt\n"; exit($hong ? 1 : 0);
