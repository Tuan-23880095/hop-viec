<?php
// Hộp việc — MCP server (Streamable HTTP, JSON-RPC 2.0)
// URL: https://<host>/mcp/<MCP_TOKEN>   (hoặc /mcp.php?token=<MCP_TOKEN>)
// Dùng cho: Claude.ai (Settings → Connectors → Add custom connector), Gemini Spark (Connected Apps → custom MCP URL),
//           Antigravity (mcp_config.json: "serverUrl"), Claude Code (claude mcp add --transport http ...).
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Mcp-Session-Id, MCP-Protocol-Version, Accept');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS, DELETE');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$cfg = hv_config();
if (!$cfg) { http_response_code(503); exit('setup required'); }
$token = (string)($_GET['token'] ?? '');
if ($token === '' && preg_match('#^Bearer\s+(.+)$#i', $_SERVER['HTTP_AUTHORIZATION'] ?? '', $m)) $token = trim($m[1]);
if (!hash_equals($cfg['mcp_token'], $token)) { http_response_code(401); header('Content-Type: application/json'); echo '{"error":"unauthorized"}'; exit; }

if ($_SERVER['REQUEST_METHOD'] === 'GET') { http_response_code(405); header('Content-Type: application/json'); echo '{"error":"use POST (Streamable HTTP, JSON responses only)"}'; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') { http_response_code(204); exit; }

$raw = file_get_contents('php://input');
$req = json_decode($raw, true);
if (!is_array($req)) rpc_error(null, -32700, 'Parse error');
$batch = array_is_list($req);
$msgs = $batch ? $req : [$req];
$out = [];
foreach ($msgs as $m) { $r = handle($m); if ($r !== null) $out[] = $r; }
if (!$out) { http_response_code(202); exit; }
header('Content-Type: application/json; charset=utf-8');
echo json_encode($batch ? $out : $out[0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;

function rpc_error($id, int $code, string $msg): never {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>$code,'message'=>$msg]], JSON_UNESCAPED_UNICODE); exit;
}
function ok($id, $result): array { return ['jsonrpc'=>'2.0','id'=>$id,'result'=>$result]; }
function text($id, $data, bool $isError = false): array {
    return ok($id, ['content'=>[['type'=>'text','text'=>is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT)]], 'isError'=>$isError]);
}

function tools(): array {
    $who = ['type'=>'string','enum'=>HV_WHO,'description'=>'claude | gemini | notebooklm | antigravity | spark | ba-sau | ba-sau-offline | co-van | tuan'];
    $status = ['type'=>'string','enum'=>HV_STATUS,'description'=>'moi | dang_lam | cho_duyet | chan | xong'];
    $usage = ['type'=>'object','description'=>'Tiêu hao CỘNG DỒN vào việc: claude_tokens, opus_tokens, gemini_tokens, agy_credits, nlm_queries, spark_tasks, local_calls (lượt gọi mô hình cục bộ của Ba Sáu) (số nguyên)',
        'properties'=>array_fill_keys(HV_USAGE_KEYS, ['type'=>'integer'])];
    return [
        ['name'=>'overview','description'=>'Tổng quan Hộp việc: số việc mở, quá hạn, chờ duyệt, tiêu hao tháng so với hạn mức. Gọi đầu phiên.','inputSchema'=>['type'=>'object','properties'=>new stdClass()]],
        ['name'=>'list_tasks','description'=>'Liệt kê việc (mặc định bỏ việc đã xong). Lọc theo status/who/projectId/group.','inputSchema'=>['type'=>'object','properties'=>[
            'status'=>$status,'who'=>$who,'projectId'=>['type'=>'string'],'group'=>['type'=>'string','enum'=>HV_GROUPS],'includeDone'=>['type'=>'boolean']]]],
        ['name'=>'get_task','description'=>'Xem chi tiết một việc (mô tả, kết quả, tiêu hao).','inputSchema'=>['type'=>'object','required'=>['id'],'properties'=>['id'=>['type'=>'string']]]],
        ['name'=>'add_task','description'=>'Thêm việc mới vào Hộp việc.','inputSchema'=>['type'=>'object','required'=>['title'],'properties'=>[
            'title'=>['type'=>'string'],'desc'=>['type'=>'string','description'=>'Yêu cầu đầu ra, nguồn, giới hạn'],'who'=>$who,'projectId'=>['type'=>'string'],
            'group'=>['type'=>'string','enum'=>HV_GROUPS],'priority'=>['type'=>'integer','minimum'=>1,'maximum'=>3],'due'=>['type'=>'string','description'=>'YYYY-MM-DD'],'status'=>$status,'actor'=>['type'=>'string']]]],
        ['name'=>'update_task','description'=>'Cập nhật việc: đổi trạng thái, giao lại, sửa hạn/mô tả. usage được cộng dồn.','inputSchema'=>['type'=>'object','required'=>['id'],'properties'=>[
            'id'=>['type'=>'string'],'status'=>$status,'who'=>$who,'priority'=>['type'=>'integer'],'due'=>['type'=>'string'],'desc'=>['type'=>'string'],'title'=>['type'=>'string'],'projectId'=>['type'=>'string'],'usage'=>$usage,'actor'=>['type'=>'string']]]],
        ['name'=>'submit_result','description'=>'Agent nộp kết quả cho một việc theo khuôn KẾT QUẢ / VẤN ĐỀ / CẦN QUYẾT ĐỊNH (≤300 từ), kèm link sản phẩm và tiêu hao; trạng thái chuyển sang cho_duyet (hoặc xong nếu markDone).','inputSchema'=>['type'=>'object','required'=>['id','result'],'properties'=>[
            'id'=>['type'=>'string'],'result'=>['type'=>'string'],'resultLink'=>['type'=>'string'],'usage'=>$usage,'markDone'=>['type'=>'boolean'],'actor'=>['type'=>'string']]]],
        ['name'=>'list_projects','description'=>'Liệt kê dự án kèm số việc đã xong / tổng.','inputSchema'=>['type'=>'object','properties'=>new stdClass()]],
        ['name'=>'add_project','description'=>'Thêm dự án.','inputSchema'=>['type'=>'object','required'=>['name'],'properties'=>['name'=>['type'=>'string'],'group'=>['type'=>'string','enum'=>HV_GROUPS],'due'=>['type'=>'string'],'goal'=>['type'=>'string']]]],
        ['name'=>'log_usage','description'=>'Ghi tiêu hao trong ngày (cộng dồn vào ngày đó). Dùng cuối mỗi phiên agent.','inputSchema'=>['type'=>'object','properties'=>array_merge(
            ['day'=>['type'=>'string','description'=>'YYYY-MM-DD, mặc định hôm nay'],'note'=>['type'=>'string'],'actor'=>['type'=>'string']], array_fill_keys(HV_USAGE_KEYS, ['type'=>'integer']))]],
        ['name'=>'usage_summary','description'=>'Tiêu hao tháng này so với hạn mức, và hôm nay.','inputSchema'=>['type'=>'object','properties'=>new stdClass()]],
        ['name'=>'giao_ngay','description'=>'Đưa một việc vào hàng chờ GIAO NGAY của ba-sau / ba-sau-offline / claude / antigravity (như Tuấn bấm nút ⚡). Trạm máy nhà nhận trong ~10 giây nếu agent rảnh.','inputSchema'=>['type'=>'object','required'=>['id','who'],'properties'=>['id'=>['type'=>'string'],'who'=>['type'=>'string','enum'=>HV_GAP_WHO],'actor'=>['type'=>'string']]]],
        ['name'=>'huy_giao_ngay','description'=>'Rút việc khỏi hàng chờ giao ngay (chỉ khi agent chưa bắt đầu).','inputSchema'=>['type'=>'object','required'=>['id'],'properties'=>['id'=>['type'=>'string'],'actor'=>['type'=>'string']]]],
        ['name'=>'hang_doi','description'=>'Hàng chờ giao ngay theo agent (việc đang làm + việc chờ, theo thứ tự Tuấn bấm).','inputSchema'=>['type'=>'object','properties'=>['who'=>['type'=>'string','enum'=>HV_GAP_WHO]]]],
        ['name'=>'nhip_tim','description'=>'Trạm giao ngay trên máy nhà báo trạng thái agent (ranh|dang_lam|het_han_muc|chua_dang_nhap|tam_dung|loi) và nhận lại hàng chờ. Gọi ~10 giây/lần.','inputSchema'=>['type'=>'object','required'=>['agents'],'properties'=>['agents'=>['type'=>'array','items'=>['type'=>'object','required'=>['who','state'],'properties'=>['who'=>['type'=>'string','enum'=>HV_GAP_WHO],'state'=>['type'=>'string','enum'=>HV_AGENT_STATES],'taskId'=>['type'=>'string'],'note'=>['type'=>'string'],'until'=>['type'=>'string']]]],'actor'=>['type'=>'string']]]],
        ['name'=>'giam_sat_gui','description'=>'Trạm đếm Ollama trên máy nhà đẩy gói giám sát (số đếm hôm nay, tổng hợp theo ngày/model/agent/việc, các lượt gọi gần đây). Gọi ~1 phút/lần; không dùng tay.','inputSchema'=>['type'=>'object','required'=>['goi'],'properties'=>['goi'=>['type'=>'object'],'actor'=>['type'=>'string']]]],
        ['name'=>'giam_sat','description'=>'Đọc gói giám sát mới nhất của máy nhà: lượt gọi, token vào/ra, thời gian, tốc độ, số lỗi theo model/agent/việc trong 7 ngày và 30 lượt gần nhất. Dùng cho thanh tra, đối chiếu tiêu hao tự khai.','inputSchema'=>['type'=>'object','properties'=>new stdClass()]],
        ['name'=>'ban_lay','description'=>'CHỈ trạm chuyển tiếp Bàn làm việc trên máy nhà dùng: lấy các yêu cầu Tuấn gửi từ tab Bàn làm việc (loai: '.implode('|', HV_BAN_LOAI).'). Trả về yeuCau[] và nhanh (giao diện đang mở).','inputSchema'=>['type'=>'object','properties'=>['toiDa'=>['type'=>'integer'],'actor'=>['type'=>'string']]]],
        ['name'=>'ban_tra','description'=>'CHỈ trạm chuyển tiếp dùng: gửi kết quả (dở dang hoặc cuối) của một yêu cầu Bàn làm việc. trangThai: dang|xong|loi. Trả về huy=true nếu Tuấn đã huỷ.','inputSchema'=>['type'=>'object','required'=>['id','trangThai'],'properties'=>['id'=>['type'=>'string'],'trangThai'=>['type'=>'string','enum'=>['dang','xong','loi']],'ketQua'=>['type'=>'object'],'ma'=>['type'=>'integer'],'actor'=>['type'=>'string']]]],
        ['name'=>'bso_lay','description'=>'CHỈ trạm Ba Sáu offline trên máy nhà dùng: lấy lệnh Tuấn bấm ở tab Ba Sáu offline (lenh: '.implode('|', HV_BSO_LENH).'). Trả về lenh[] và nhanh (trang đang mở).','inputSchema'=>['type'=>'object','properties'=>new stdClass()]],
        ['name'=>'bso_bao','description'=>'CHỈ trạm Ba Sáu offline dùng: gửi diễn biến lên tab Ba Sáu offline. tin[]: {loai: '.implode('|', HV_BSO_TIN).', noiDung}; tt: {trangThai: ranh|dang_lam|hoi|loi, cauHoi, conViec, ghiChu}.','inputSchema'=>['type'=>'object','properties'=>['tin'=>['type'=>'array','items'=>['type'=>'object']],'tt'=>['type'=>'object']]]],
        ['name'=>'trang_thai_agent','description'=>'Trạng thái hiện tại của ba-sau, ba-sau-offline, claude, antigravity trên máy nhà + số việc đang chờ.','inputSchema'=>['type'=>'object','properties'=>new stdClass()]],
        ['name'=>'tram_train','description'=>'CHỈ dành cho trạm train trên máy nhà (tram_train.py): báo trạng thái việc train, nộp kết quả lệnh và nhận lệnh Tuấn bấm trên trang. Agent khác không gọi: gọi vào sẽ lấy mất lệnh của trạm.','inputSchema'=>['type'=>'object','required'=>['trang_thai'],'properties'=>['trang_thai'=>['type'=>'object'],'ket_qua'=>['type'=>'array','items'=>['type'=>'object','properties'=>['id'=>['type'=>'string'],'ok'=>['type'=>'boolean'],'thong_bao'=>['type'=>'string']]]],'actor'=>['type'=>'string']]]],
        ['name'=>'oppm_get','description'=>'Đọc kế hoạch OPPM (ma trận quản lý dự án một trang) của một dự án: mục tiêu, dòng công việc × tuần, người phụ trách A/B/C, kinh phí, rủi ro, cùng trạng thái từng dòng tính từ lịch và các việc được gắn (xong|chan|tre|den-han|dang|chua). Xem trên web: /oppm.php?p=<projectId>.','inputSchema'=>['type'=>'object','required'=>['projectId'],'properties'=>['projectId'=>['type'=>'string']]]],
        ['name'=>'oppm_set','description'=>'Ghi (thay toàn bộ) kế hoạch OPPM của một dự án. plan = {start:"YYYY-MM-DD" thứ Hai tuần 1, weeks:1..52, skipWeeks:[tuần nghỉ], objectives:[{id,name}], owners:[{id,name}], rows:[{id,title,obj:[id mục tiêu],weeks:[số tuần],milestones:[{week,label}],raci:{ownerId:"A"|"B"|"C"},taskIds:[id việc],done:false}], budget:[{name,amount,when}], unit:"triệu đồng", risks:[{risk,action}], note}. Đọc oppm_get trước, sửa rồi gửi lại cả plan.','inputSchema'=>['type'=>'object','required'=>['projectId','plan'],'properties'=>['projectId'=>['type'=>'string'],'plan'=>['type'=>'object'],'actor'=>['type'=>'string']]]],
        ['name'=>'oppm_link_task','description'=>'Gắn một việc Hộp việc vào một dòng OPPM (unlink=true để gỡ). Trạng thái dòng sẽ theo trạng thái các việc gắn vào.','inputSchema'=>['type'=>'object','required'=>['projectId','rowId','taskId'],'properties'=>['projectId'=>['type'=>'string'],'rowId'=>['type'=>'string'],'taskId'=>['type'=>'string'],'unlink'=>['type'=>'boolean'],'actor'=>['type'=>'string']]]],
        ['name'=>'set_budgets','description'=>'Đặt hạn mức tháng (chỉ Tuấn/quản gia).','inputSchema'=>['type'=>'object','properties'=>array_fill_keys(HV_USAGE_KEYS, ['type'=>'integer'])]],
    ];
}

function handle(array $m): ?array {
    $id = $m['id'] ?? null; $method = $m['method'] ?? ''; $p = $m['params'] ?? [];
    if (str_starts_with($method, 'notifications/')) return null;
    switch ($method) {
        case 'initialize':
            return ok($id, ['protocolVersion'=>$p['protocolVersion'] ?? '2025-06-18','capabilities'=>['tools'=>new stdClass()],
                'serverInfo'=>['name'=>'hop-viec','version'=>'1.0.0'],
                'instructions'=>"Hộp việc của Tuấn — kho việc dùng chung cho đội agent. Quy tắc: (1) gọi overview đầu phiên; (2) chỉ nhận việc có who = tên của bạn; (3) nộp kết quả bằng submit_result theo khuôn KẾT QUẢ / VẤN ĐỀ / CẦN QUYẾT ĐỊNH, tối đa 300 từ, file sản phẩm để trên Drive và ghi link; (4) ghi tiêu hao bằng log_usage cuối phiên; (5) không tự đánh dấu xong — Tuấn duyệt."]);
        case 'ping': return ok($id, new stdClass());
        case 'tools/list': return ok($id, ['tools'=>tools()]);
        case 'tools/call':
            $name = $p['name'] ?? ''; $a = $p['arguments'] ?? []; $actor = (string)($a['actor'] ?? 'mcp');
            try {
                switch ($name) {
                    case 'overview': return text($id, hv_overview());
                    case 'list_tasks': return text($id, hv_list_tasks($a));
                    case 'get_task': $t = hv_get_task((string)$a['id']); return $t ? text($id, $t) : text($id, 'Không có việc '.$a['id'], true);
                    case 'add_task': return text($id, hv_add_task($a, $actor));
                    case 'update_task': $t = hv_update_task((string)$a['id'], $a, $actor); return $t ? text($id, $t) : text($id, 'Không có việc '.$a['id'], true);
                    case 'submit_result':
                        $d = ['result'=>(string)$a['result'], 'status'=>!empty($a['markDone']) ? 'xong' : 'cho_duyet'];
                        if (isset($a['resultLink'])) $d['resultLink'] = (string)$a['resultLink'];
                        if (isset($a['usage'])) $d['usage'] = $a['usage'];
                        $t = hv_update_task((string)$a['id'], $d, $actor); return $t ? text($id, $t) : text($id, 'Không có việc '.$a['id'], true);
                    case 'list_projects': return text($id, hv_list_projects());
                    case 'add_project': return text($id, hv_add_project($a, $actor));
                    case 'log_usage': return text($id, hv_log_usage((string)($a['day'] ?? hv_today()), $a, $actor, true));
                    case 'usage_summary': return text($id, hv_usage_summary());
                    case 'set_budgets': return text($id, hv_set_budgets($a));
                    case 'giao_ngay': return text($id, hv_giao_ngay((string)$a['id'], (string)$a['who'], $actor));
                    case 'huy_giao_ngay': return text($id, hv_huy_giao_ngay((string)$a['id'], $actor));
                    case 'hang_doi': return text($id, hv_hang_doi((string)($a['who'] ?? '')));
                    case 'nhip_tim': return text($id, hv_nhip_tim((array)($a['agents'] ?? []), $actor));
                    case 'trang_thai_agent': return text($id, hv_agents());
                    case 'tram_train':
                        if ($actor !== 'tram-train') return text($id, 'Công cụ này chỉ dành cho trạm train trên máy nhà', true);
                        return text($id, hv_train_tram((array)($a['trang_thai'] ?? []), (array)($a['ket_qua'] ?? [])));
                    case 'giam_sat_gui': return text($id, hv_giam_sat_gui((array)($a['goi'] ?? []), $actor));
                    case 'giam_sat': return text($id, hv_giam_sat());
                    case 'ban_lay': return text($id, hv_ban_lay((int)($a['toiDa'] ?? 4)));
        case 'bso_lay': return text($id, hv_bso_lay());
        case 'bso_bao': return text($id, hv_bso_bao((array)($a['tin'] ?? []), (array)($a['tt'] ?? [])));
                    case 'ban_tra': return text($id, hv_ban_tra((string)($a['id'] ?? ''), (string)($a['trangThai'] ?? ''), $a['ketQua'] ?? null, (int)($a['ma'] ?? 0)));
                    case 'oppm_get': return text($id, hv_oppm_get((string)($a['projectId'] ?? '')));
                    case 'oppm_set': return text($id, hv_oppm_set((string)($a['projectId'] ?? ''), (array)($a['plan'] ?? []), $actor));
                    case 'oppm_link_task': return text($id, hv_oppm_link((string)($a['projectId'] ?? ''), (string)($a['rowId'] ?? ''), (string)($a['taskId'] ?? ''), !empty($a['unlink']), $actor));
                    default: return ['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>-32602,'message'=>"Unknown tool: $name"]];
                }
            } catch (Throwable $e) { return text($id, 'Lỗi: '.$e->getMessage(), true); }
        default:
            if ($id === null) return null;
            return ['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>-32601,'message'=>"Method not found: $method"]];
    }
}
