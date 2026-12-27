<?php
// Hộp việc — thư viện dùng chung (PHP 8.x + SQLite)
declare(strict_types=1);
mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Ho_Chi_Minh');

define('HV_ROOT', __DIR__);
// Dữ liệu + config nằm NGOÀI thư mục deploy (để Git auto-deploy không xoá mất):
// đi lên từ thư mục app, tìm thư mục 'public_html' cao nhất và dùng <cha của nó>/hopviec-data.
// Ví dụ Hostinger: domains/hopviec.diemdanhsv.com/public_html/... -> domains/hopviec.diemdanhsv.com/hopviec-data
// Có thể ép bằng biến môi trường HV_DATA_DIR. Nếu không ghi được thì dùng <app>/data.
function hv_data_dir(): string {
    static $dir = null; if ($dir) return $dir;
    $cands = [];
    if (!empty($_SERVER['HV_DATA_DIR'])) $cands[] = $_SERVER['HV_DATA_DIR'];
    elseif (getenv('HV_DATA_DIR')) $cands[] = getenv('HV_DATA_DIR');
    $top = null; $d = HV_ROOT;
    for ($i = 0; $i < 6; $i++) { if (basename($d) === 'public_html') $top = $d; $parent = dirname($d); if ($parent === $d) break; $d = $parent; }
    if ($top) $cands[] = dirname($top) . '/hopviec-data';
    $cands[] = HV_ROOT . '/data';
    foreach ($cands as $c) { if (!is_dir($c)) @mkdir($c, 0750, true); if (is_dir($c) && is_writable($c)) return $dir = $c; }
    return $dir = HV_ROOT . '/data';
}
define('HV_DATA', hv_data_dir());
define('HV_CONFIG', HV_DATA . '/config.php');
if (!file_exists(HV_DATA . '/.htaccess')) @file_put_contents(HV_DATA . '/.htaccess', "Require all denied\n");

function hv_config(): ?array {
    if (!file_exists(HV_CONFIG)) return null;
    $c = include HV_CONFIG;
    return is_array($c) ? $c : null;
}

function hv_db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . HV_DATA . '/hopviec.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA foreign_keys=ON');
    hv_migrate($pdo);
    return $pdo;
}

function hv_migrate(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
        id TEXT PRIMARY KEY, name TEXT NOT NULL, grp TEXT DEFAULT '', due TEXT DEFAULT '', goal TEXT DEFAULT '',
        status TEXT DEFAULT 'mo', created_at TEXT, updated_at TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
        id TEXT PRIMARY KEY, project_id TEXT DEFAULT '', title TEXT NOT NULL, grp TEXT DEFAULT '', who TEXT DEFAULT 'claude',
        priority INTEGER DEFAULT 2, due TEXT DEFAULT '', descr TEXT DEFAULT '', status TEXT DEFAULT 'moi',
        result TEXT DEFAULT '', result_link TEXT DEFAULT '', usage_json TEXT DEFAULT '{}',
        created_at TEXT, created_by TEXT DEFAULT '', updated_at TEXT, updated_by TEXT DEFAULT '')");
    $pdo->exec("CREATE TABLE IF NOT EXISTS usage (
        day TEXT PRIMARY KEY, claude_tokens INTEGER DEFAULT 0, opus_tokens INTEGER DEFAULT 0, gemini_tokens INTEGER DEFAULT 0,
        agy_credits INTEGER DEFAULT 0, nlm_queries INTEGER DEFAULT 0, spark_tasks INTEGER DEFAULT 0, local_calls INTEGER DEFAULT 0,
        note TEXT DEFAULT '', updated_at TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS budgets (key TEXT PRIMARY KEY, value INTEGER NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS log (id INTEGER PRIMARY KEY AUTOINCREMENT, ts TEXT, actor TEXT, action TEXT, task_id TEXT, detail TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL)");
    $n = (int)$pdo->query("SELECT COUNT(*) FROM budgets")->fetchColumn();
    if ($n === 0) {
        $st = $pdo->prepare("INSERT INTO budgets(key,value) VALUES(?,?)");
        foreach (['claude_tokens'=>2000000,'opus_tokens'=>300000,'gemini_tokens'=>5000000,'agy_credits'=>1000,'nlm_queries'=>1200,'spark_tasks'=>300] as $k=>$v) $st->execute([$k,$v]);
    }
    // Ba Sáu (máy nhà): cột lượt gọi mô hình cục bộ cho CSDL cũ + hạn mức mặc định
    $cols = array_column($pdo->query("PRAGMA table_info(usage)")->fetchAll(), 'name');
    if (!in_array('local_calls', $cols, true)) $pdo->exec("ALTER TABLE usage ADD COLUMN local_calls INTEGER DEFAULT 0");
    $pdo->exec("INSERT OR IGNORE INTO budgets(key,value) VALUES('local_calls',30000)");
    // Giao ngay: hàng chờ ưu tiên do Tuấn bấm nút ⚡ + bảng trạng thái agent (nhịp tim từ máy nhà)
    $tcols = array_column($pdo->query("PRAGMA table_info(tasks)")->fetchAll(), 'name');
    if (!in_array('gap_at', $tcols, true)) $pdo->exec("ALTER TABLE tasks ADD COLUMN gap_at TEXT DEFAULT ''");
    if (!in_array('gap_who', $tcols, true)) $pdo->exec("ALTER TABLE tasks ADD COLUMN gap_who TEXT DEFAULT ''");
    $pdo->exec("CREATE TABLE IF NOT EXISTS agents (
        who TEXT PRIMARY KEY, state TEXT DEFAULT '', task_id TEXT DEFAULT '', note TEXT DEFAULT '', until TEXT DEFAULT '', updated_at TEXT)");
}

const HV_USAGE_KEYS = ['claude_tokens','opus_tokens','gemini_tokens','agy_credits','nlm_queries','spark_tasks','local_calls'];
const HV_WHO = ['claude','gemini','notebooklm','antigravity','spark','ba-sau','ba-sau-offline','co-van','tuan'];
const HV_STATUS = ['moi','dang_lam','cho_duyet','chan','xong'];
const HV_GROUPS = ['nghien-cuu','giang-day','edtech','quan-ly'];
const HV_GAP_WHO = ['ba-sau','ba-sau-offline','claude','antigravity']; // agent chạy được ngay trên máy nhà
const HV_AGENT_STATES = ['ranh','dang_lam','het_han_muc','chua_dang_nhap','tam_dung','loi'];

function hv_now(): string { return date('c'); }
function hv_today(): string { return date('Y-m-d'); }
function hv_id(string $p): string { return $p . base_convert((string)(int)(microtime(true)*1000), 10, 36) . substr(bin2hex(random_bytes(2)),0,3); }

function hv_json(mixed $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function hv_task_out(array $r): array {
    $r['usage'] = json_decode($r['usage_json'] ?: '{}', true) ?: [];
    $r['priority'] = (int)$r['priority'];
    unset($r['usage_json']);
    $r['desc'] = $r['descr']; unset($r['descr']);
    $r['group'] = $r['grp']; unset($r['grp']);
    $r['projectId'] = $r['project_id']; unset($r['project_id']);
    $r['resultLink'] = $r['result_link']; unset($r['result_link']);
    $r['gapAt'] = (string)($r['gap_at'] ?? ''); unset($r['gap_at']);
    $r['gapWho'] = (string)($r['gap_who'] ?? ''); unset($r['gap_who']);
    return $r;
}
function hv_project_out(array $r): array { $r['group']=$r['grp']; unset($r['grp']); return $r; }

function hv_log(string $actor, string $action, string $taskId = '', string $detail = ''): void {
    hv_db()->prepare("INSERT INTO log(ts,actor,action,task_id,detail) VALUES(?,?,?,?,?)")
        ->execute([hv_now(), $actor, $action, $taskId, mb_substr($detail,0,500)]);
}

// ---------- Thao tác dữ liệu (dùng chung cho API và MCP) ----------
function hv_list_tasks(array $f = []): array {
    $w = []; $p = [];
    if (!empty($f['status'])) { $w[] = 'status = ?'; $p[] = $f['status']; }
    if (!empty($f['who'])) { $w[] = 'who = ?'; $p[] = $f['who']; }
    if (!empty($f['projectId'])) { $w[] = 'project_id = ?'; $p[] = $f['projectId']; }
    if (!empty($f['group'])) { $w[] = 'grp = ?'; $p[] = $f['group']; }
    if (empty($f['includeDone'])) { $w[] = "status != 'xong'"; }
    // việc Tuấn bấm "giao ngay" (còn Mới) luôn đứng đầu, theo thứ tự bấm
    $sql = 'SELECT * FROM tasks' . ($w ? ' WHERE ' . implode(' AND ', $w) : '')
         . " ORDER BY CASE WHEN gap_at != '' AND status = 'moi' THEN 0 ELSE 1 END, gap_at ASC, priority DESC, due ASC, created_at ASC";
    $st = hv_db()->prepare($sql); $st->execute($p);
    return array_map('hv_task_out', $st->fetchAll());
}
function hv_get_task(string $id): ?array {
    $st = hv_db()->prepare('SELECT * FROM tasks WHERE id = ?'); $st->execute([$id]);
    $r = $st->fetch(); return $r ? hv_task_out($r) : null;
}
function hv_add_task(array $d, string $actor): array {
    $id = $d['id'] ?? hv_id('t');
    $who = in_array($d['who'] ?? '', HV_WHO, true) ? $d['who'] : 'claude';
    hv_db()->prepare("INSERT INTO tasks(id,project_id,title,grp,who,priority,due,descr,status,result,result_link,usage_json,created_at,created_by,updated_at,updated_by)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
        $id, (string)($d['projectId'] ?? ''), trim((string)($d['title'] ?? 'Việc chưa đặt tên')), (string)($d['group'] ?? ''), $who,
        max(1, min(3, (int)($d['priority'] ?? 2))), (string)($d['due'] ?? ''), (string)($d['desc'] ?? ''),
        in_array($d['status'] ?? '', HV_STATUS, true) ? $d['status'] : 'moi', (string)($d['result'] ?? ''), (string)($d['resultLink'] ?? ''),
        json_encode($d['usage'] ?? new stdClass()), hv_now(), $actor, hv_now(), $actor]);
    hv_log($actor, 'add_task', $id, (string)($d['title'] ?? ''));
    return hv_get_task($id);
}
function hv_update_task(string $id, array $d, string $actor): ?array {
    $cur = hv_get_task($id); if (!$cur) return null;
    $map = ['title'=>'title','projectId'=>'project_id','group'=>'grp','who'=>'who','priority'=>'priority','due'=>'due','desc'=>'descr','status'=>'status','result'=>'result','resultLink'=>'result_link'];
    $set = []; $p = [];
    foreach ($map as $k => $col) if (array_key_exists($k, $d)) { $set[] = "$col = ?"; $p[] = $k === 'priority' ? max(1,min(3,(int)$d[$k])) : (string)$d[$k]; }
    if (isset($d['usage']) && is_array($d['usage'])) { // cộng dồn tiêu hao
        $u = $cur['usage']; foreach ($d['usage'] as $k => $v) if (in_array($k, HV_USAGE_KEYS, true)) $u[$k] = (int)($u[$k] ?? 0) + (int)$v;
        $set[] = 'usage_json = ?'; $p[] = json_encode($u);
    }
    if (!$set) return $cur;
    $set[] = 'updated_at = ?'; $p[] = hv_now(); $set[] = 'updated_by = ?'; $p[] = $actor; $p[] = $id;
    hv_db()->prepare('UPDATE tasks SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($p);
    hv_log($actor, 'update_task', $id, json_encode(array_keys($d), JSON_UNESCAPED_UNICODE));
    return hv_get_task($id);
}
function hv_delete_task(string $id, string $actor): bool {
    $n = hv_db()->prepare('DELETE FROM tasks WHERE id = ?'); $n->execute([$id]);
    hv_log($actor, 'delete_task', $id); return $n->rowCount() > 0;
}
function hv_list_projects(): array {
    $rows = hv_db()->query('SELECT * FROM projects ORDER BY created_at ASC')->fetchAll();
    $cnt = hv_db()->query("SELECT project_id, COUNT(*) n, SUM(status='xong') done FROM tasks GROUP BY project_id")->fetchAll();
    $m = []; foreach ($cnt as $c) $m[$c['project_id']] = $c;
    return array_map(function($r) use ($m){ $r = hv_project_out($r); $r['tasks']=(int)($m[$r['id']]['n']??0); $r['done']=(int)($m[$r['id']]['done']??0); return $r; }, $rows);
}
function hv_add_project(array $d, string $actor): array {
    $id = $d['id'] ?? hv_id('p');
    hv_db()->prepare("INSERT INTO projects(id,name,grp,due,goal,status,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?)")
        ->execute([$id, trim((string)($d['name'] ?? 'Dự án')), (string)($d['group'] ?? ''), (string)($d['due'] ?? ''), (string)($d['goal'] ?? ''), 'mo', hv_now(), hv_now()]);
    hv_log($actor, 'add_project', $id, (string)($d['name'] ?? ''));
    foreach (hv_list_projects() as $p) if ($p['id'] === $id) return $p;
    return ['id'=>$id];
}
function hv_update_project(string $id, array $d, string $actor): bool {
    $map = ['name'=>'name','group'=>'grp','due'=>'due','goal'=>'goal','status'=>'status'];
    $set=[];$p=[]; foreach ($map as $k=>$c) if (array_key_exists($k,$d)) { $set[]="$c = ?"; $p[]=(string)$d[$k]; }
    if (!$set) return false; $set[]='updated_at = ?'; $p[]=hv_now(); $p[]=$id;
    hv_db()->prepare('UPDATE projects SET '.implode(', ',$set).' WHERE id = ?')->execute($p);
    hv_log($actor,'update_project',$id); return true;
}
function hv_delete_project(string $id, string $actor): bool {
    $st = hv_db()->prepare('DELETE FROM projects WHERE id = ?'); $st->execute([$id]);
    hv_db()->prepare("UPDATE tasks SET project_id = '' WHERE project_id = ?")->execute([$id]);
    hv_log($actor,'delete_project',$id); return $st->rowCount() > 0;
}
function hv_budgets(): array { $o=[]; foreach (hv_db()->query('SELECT key,value FROM budgets') as $r) $o[$r['key']]=(int)$r['value']; return $o; }
function hv_set_budgets(array $d): array {
    $st = hv_db()->prepare('INSERT INTO budgets(key,value) VALUES(?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value');
    foreach ($d as $k=>$v) if (in_array($k, HV_USAGE_KEYS, true)) $st->execute([$k,(int)$v]);
    return hv_budgets();
}
function hv_usage_days(int $days = 31): array {
    $st = hv_db()->prepare('SELECT * FROM usage WHERE day >= ? ORDER BY day DESC'); $st->execute([date('Y-m-d', strtotime("-$days days"))]);
    return array_map(function($r){ foreach (HV_USAGE_KEYS as $k) $r[$k]=(int)$r[$k]; return $r; }, $st->fetchAll());
}
function hv_log_usage(string $day, array $d, string $actor, bool $add = true): array {
    $cur = hv_db()->prepare('SELECT * FROM usage WHERE day = ?'); $cur->execute([$day]); $cur = $cur->fetch() ?: [];
    $vals = []; foreach (HV_USAGE_KEYS as $k) $vals[$k] = ($add ? (int)($cur[$k] ?? 0) : 0) + (int)($d[$k] ?? 0);
    if (!$add) foreach (HV_USAGE_KEYS as $k) if (!array_key_exists($k,$d)) $vals[$k] = (int)($cur[$k] ?? 0);
    $note = isset($d['note']) ? ($add && !empty($cur['note']) ? $cur['note'] . ' | ' . $d['note'] : (string)$d['note']) : ($cur['note'] ?? '');
    hv_db()->prepare('INSERT INTO usage(day,claude_tokens,opus_tokens,gemini_tokens,agy_credits,nlm_queries,spark_tasks,local_calls,note,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?)
        ON CONFLICT(day) DO UPDATE SET claude_tokens=excluded.claude_tokens,opus_tokens=excluded.opus_tokens,gemini_tokens=excluded.gemini_tokens,agy_credits=excluded.agy_credits,nlm_queries=excluded.nlm_queries,spark_tasks=excluded.spark_tasks,local_calls=excluded.local_calls,note=excluded.note,updated_at=excluded.updated_at')
        ->execute([$day,$vals['claude_tokens'],$vals['opus_tokens'],$vals['gemini_tokens'],$vals['agy_credits'],$vals['nlm_queries'],$vals['spark_tasks'],$vals['local_calls'],$note,hv_now()]);
    hv_log($actor, $add ? 'add_usage' : 'set_usage', '', $day . ' ' . json_encode($d));
    return array_merge(['day'=>$day], $vals, ['note'=>$note]);
}
function hv_usage_summary(): array {
    $ym = date('Y-m'); $b = hv_budgets(); $m = [];
    foreach (HV_USAGE_KEYS as $k) $m[$k] = 0;
    foreach (hv_db()->query("SELECT * FROM usage WHERE day LIKE '$ym%'") as $r) foreach (HV_USAGE_KEYS as $k) $m[$k] += (int)$r[$k];
    $out = ['month'=>$ym, 'used'=>$m, 'budget'=>$b, 'pct'=>[]];
    foreach (HV_USAGE_KEYS as $k) $out['pct'][$k] = !empty($b[$k]) ? round(100*$m[$k]/$b[$k]) : 0;
    $t = hv_db()->prepare('SELECT * FROM usage WHERE day = ?'); $t->execute([hv_today()]); $out['today'] = $t->fetch() ?: null;
    return $out;
}
function hv_overview(): array {
    $open = hv_list_tasks(); $late = 0; foreach ($open as $t) if ($t['due'] && $t['due'] < hv_today()) $late++;
    $review = (int)hv_db()->query("SELECT COUNT(*) FROM tasks WHERE status='cho_duyet'")->fetchColumn();
    return ['open'=>count($open),'late'=>$late,'review'=>$review,'usage'=>hv_usage_summary(),'today'=>hv_today()];
}

// ---------- Giao ngay (nút ⚡) + trạng thái agent ----------
// Tuấn bấm ⚡ Ba Sáu / ⚡ Claude / ⚡ Anti trên một việc: việc được giao cho agent đó, về trạng thái Mới
// và vào hàng chờ ưu tiên của agent. Trạm giao ngay trên máy nhà hỏi hàng chờ mỗi ~10 giây (nhip_tim):
// agent rảnh thì nhận việc đầu hàng ngay, bận thì việc đợi tới lượt.
function hv_giao_ngay(string $id, string $who, string $actor): array {
    if (!in_array($who, HV_GAP_WHO, true)) throw new RuntimeException('Chỉ giao ngay được cho: ' . implode(', ', HV_GAP_WHO));
    $t = hv_get_task($id); if (!$t) throw new RuntimeException('Không có việc ' . $id);
    if ($t['status'] === 'dang_lam' && $t['gapAt'] !== '') throw new RuntimeException('Việc này đang được ' . $t['who'] . ' làm, chờ xong rồi giao lại');
    if ($t['status'] === 'xong') throw new RuntimeException('Việc đã Xong; mở lại (đổi trạng thái) trước khi giao ngay');
    hv_db()->prepare("UPDATE tasks SET who = ?, gap_at = ?, gap_who = ?, status = 'moi', updated_at = ?, updated_by = ? WHERE id = ?")
        ->execute([$who, hv_now(), $who, hv_now(), $actor, $id]);
    hv_log($actor, 'giao_ngay', $id, $who);
    return ['task' => hv_get_task($id), 'hang_doi' => hv_hang_doi($who)[$who] ?? []];
}
function hv_huy_giao_ngay(string $id, string $actor): array {
    $t = hv_get_task($id); if (!$t) throw new RuntimeException('Không có việc ' . $id);
    if ($t['gapAt'] === '') return ['task' => $t, 'note' => 'Việc không ở hàng chờ giao ngay'];
    if ($t['status'] !== 'moi') throw new RuntimeException('Agent đã bắt đầu làm, không huỷ được nữa');
    hv_db()->prepare("UPDATE tasks SET gap_at = '', gap_who = '', updated_at = ?, updated_by = ? WHERE id = ?")->execute([hv_now(), $actor, $id]);
    hv_log($actor, 'huy_giao_ngay', $id, $t['gapWho']);
    return ['task' => hv_get_task($id)];
}
/** Hàng chờ giao ngay theo agent: việc đang làm (nếu có) + việc chờ theo thứ tự bấm. */
function hv_hang_doi(string $who = ''): array {
    $w = "gap_at != '' AND status IN ('moi','dang_lam')"; $p = [];
    if ($who !== '') { $w .= ' AND gap_who = ?'; $p[] = $who; }
    $st = hv_db()->prepare("SELECT id, title, gap_who, gap_at, status, descr, project_id, priority FROM tasks WHERE $w ORDER BY gap_at ASC");
    $st->execute($p);
    $out = []; foreach (HV_GAP_WHO as $a) if ($who === '' || $who === $a) $out[$a] = [];
    foreach ($st->fetchAll() as $r) {
        $q = &$out[$r['gap_who']];
        $q[] = ['id'=>$r['id'], 'title'=>$r['title'], 'status'=>$r['status'], 'gapAt'=>$r['gap_at'], 'desc'=>$r['descr'],
                'projectId'=>$r['project_id'], 'priority'=>(int)$r['priority'],
                'viTri'=>$r['status'] === 'moi' ? 1 + count(array_filter($q, fn($x) => $x['status'] === 'moi')) : 0];
        unset($q);
    }
    return $out;
}
/** Nhịp tim từ máy nhà: ghi trạng thái từng agent, trả về hàng chờ của các agent đó (1 lượt gọi / ~10 giây). */
function hv_nhip_tim(array $agents, string $actor): array {
    $st = hv_db()->prepare("INSERT INTO agents(who,state,task_id,note,until,updated_at) VALUES(?,?,?,?,?,?)
        ON CONFLICT(who) DO UPDATE SET state=excluded.state, task_id=excluded.task_id, note=excluded.note, until=excluded.until, updated_at=excluded.updated_at");
    $whos = [];
    foreach ($agents as $a) {
        $w = (string)($a['who'] ?? ''); if (!in_array($w, HV_GAP_WHO, true)) continue;
        $s = (string)($a['state'] ?? 'ranh'); if (!in_array($s, HV_AGENT_STATES, true)) $s = 'loi';
        $st->execute([$w, $s, (string)($a['taskId'] ?? ''), mb_substr((string)($a['note'] ?? ''), 0, 200), (string)($a['until'] ?? ''), hv_now()]);
        $whos[] = $w;
    }
    $q = hv_hang_doi();
    return ['hang_doi' => $whos ? array_intersect_key($q, array_flip($whos)) : $q, 'luc' => hv_now()];
}
/** Trạng thái agent cho giao diện; mất nhịp tim > 90 giây thì coi như máy nhà mất kết nối. */
function hv_agents(): array {
    $rows = []; foreach (hv_db()->query('SELECT * FROM agents') as $r) $rows[$r['who']] = $r;
    $out = []; $q = hv_hang_doi();
    foreach (HV_GAP_WHO as $w) {
        $r = $rows[$w] ?? null;
        $tuoi = $r && $r['updated_at'] ? time() - strtotime($r['updated_at']) : null;
        $state = !$r ? 'chua_ket_noi' : ($tuoi > 90 ? 'mat_ket_noi' : $r['state']);
        $tt = ''; if ($r && $r['task_id']) { $t = hv_get_task($r['task_id']); $tt = $t['title'] ?? ''; }
        $out[] = ['who'=>$w, 'state'=>$state, 'taskId'=>$r['task_id'] ?? '', 'taskTitle'=>$tt, 'note'=>$r['note'] ?? '',
                  'until'=>$r['until'] ?? '', 'updatedAt'=>$r['updated_at'] ?? '', 'cho'=>count(array_filter($q[$w], fn($x) => $x['status'] === 'moi'))];
    }
    return $out;
}

// ---------- Điều khiển train trên máy nhà ----------
// Trang chỉ ghi yêu cầu vào CSDL. Trạm trên máy nhà (dieu-khien-train/tram_train.py) tự hỏi lấy, nên máy nhà không mở cổng nào.
// Lệnh là danh sách cố định và trạm chỉ chạy việc đã khai sẵn trên máy nhà: không gửi được câu lệnh tuỳ ý.
const HV_TRAIN_LENH = ['chay','dung','kiem_tra','bat_ollama','tat_ollama','nho_claude','nho_anti'];
const HV_TRAIN_LENH_CHUNG = ['bat_ollama','tat_ollama']; // không gắn với một việc
const HV_TRAIN_MAT_KET_NOI = 75;  // giây không có nhịp → coi như máy nhà tắt
const HV_TRAIN_HAN = 90;          // lệnh chưa ai nhận sau ngần này giây thì bỏ, để máy mở lại không tự chạy lệnh cũ
const HV_TRAIN_HAN_LAM = 2100;    // đã nhận mà quá 35 phút không báo lại

function hv_train_db(): PDO {
    static $ok = false; $db = hv_db();
    if (!$ok) { $db->exec("CREATE TABLE IF NOT EXISTS lenh_train (id TEXT PRIMARY KEY, lenh TEXT NOT NULL, viec TEXT DEFAULT '', dong_y INTEGER DEFAULT 0,
        trang_thai TEXT DEFAULT 'cho', ket_qua TEXT DEFAULT '', tao_luc INTEGER, nhan_luc INTEGER DEFAULT 0, xong_luc INTEGER DEFAULT 0)"); $ok = true; }
    return $db;
}
function hv_train_don(): void {
    $db = hv_train_db(); $t = time();
    $db->prepare("UPDATE lenh_train SET trang_thai='het_han', xong_luc=?, ket_qua='Máy nhà không nhận kịp, lệnh đã bỏ.' WHERE trang_thai='cho' AND tao_luc < ?")->execute([$t, $t - HV_TRAIN_HAN]);
    $db->prepare("UPDATE lenh_train SET trang_thai='khong_ro', xong_luc=?, ket_qua='Máy nhà đã nhận nhưng không báo lại. Xem trạng thái việc.' WHERE trang_thai='da_nhan' AND nhan_luc < ?")->execute([$t, $t - HV_TRAIN_HAN_LAM]);
    $db->prepare("DELETE FROM lenh_train WHERE tao_luc < ?")->execute([$t - 90 * 86400]);
}
/** Dữ liệu cho tab Train. */
function hv_train_xem(): array {
    hv_train_don(); hv_set_setting('train_xem', (string)time());
    $tram = json_decode(hv_setting('train_tram', '{}'), true) ?: []; $luc = (int)($tram['luc'] ?? 0);
    return ['ket_noi' => $luc > 0 && time() - $luc <= HV_TRAIN_MAT_KET_NOI, 'luc' => $luc ? date('c', $luc) : '', 'tram' => $tram['tt'] ?? new stdClass(),
            'lenh' => array_map(fn($r) => array_merge($r, ['tao_luc' => date('c', (int)$r['tao_luc'])]), hv_train_db()->query("SELECT id,lenh,viec,trang_thai,ket_qua,tao_luc FROM lenh_train ORDER BY tao_luc DESC, rowid DESC LIMIT 12")->fetchAll())];
}
/** Tuấn bấm nút trên trang. */
function hv_train_gui(string $lenh, string $viec, bool $dongY): array {
    if (!in_array($lenh, HV_TRAIN_LENH, true)) throw new InvalidArgumentException('Lệnh không có trong danh sách');
    $x = hv_train_xem();
    if (!$x['ket_noi']) throw new RuntimeException('Máy nhà đang tắt hoặc trạm train chưa chạy, nên chưa gửi được lệnh');
    if (in_array($lenh, HV_TRAIN_LENH_CHUNG, true)) $viec = '';
    elseif (!in_array($viec, array_column((array)($x['tram']['viec'] ?? []), 'ten'), true)) throw new InvalidArgumentException('Máy nhà không có việc này');
    $st = hv_train_db()->prepare("SELECT COUNT(*) FROM lenh_train WHERE trang_thai IN ('cho','da_nhan') AND lenh = ? AND viec = ?"); $st->execute([$lenh, $viec]);
    if ((int)$st->fetchColumn() > 0) throw new RuntimeException('Lệnh này vừa gửi rồi, đang chờ máy nhà làm');
    $id = hv_id('tr');
    hv_train_db()->prepare("INSERT INTO lenh_train(id,lenh,viec,dong_y,tao_luc) VALUES(?,?,?,?,?)")->execute([$id, $lenh, $viec, $dongY ? 1 : 0, time()]);
    hv_log('tuan', 'train_' . $lenh, '', $viec);
    return hv_train_xem();
}
/** Trạm máy nhà báo trạng thái, nộp kết quả lệnh cũ và nhận lệnh mới (mỗi lệnh chỉ giao một lần). */
function hv_train_tram(array $tt, array $ketQua): array {
    $db = hv_train_db();
    if (strlen((string)json_encode($tt)) > 60000) throw new InvalidArgumentException('Trạng thái quá dài');
    hv_set_setting('train_tram', json_encode(['luc' => time(), 'tt' => $tt], JSON_UNESCAPED_UNICODE));
    $st = $db->prepare("UPDATE lenh_train SET trang_thai=?, ket_qua=?, xong_luc=? WHERE id=? AND trang_thai IN ('da_nhan','khong_ro')");
    foreach ($ketQua as $k) {
        $st->execute([!empty($k['ok']) ? 'xong' : 'loi', mb_substr((string)($k['thong_bao'] ?? ''), 0, 1500), time(), (string)($k['id'] ?? '')]);
        if ($st->rowCount()) hv_log('may-nha', !empty($k['ok']) ? 'train_xong' : 'train_loi', '', (string)($k['id'] ?? '') . ' ' . (string)($k['thong_bao'] ?? ''));
    }
    hv_train_don();
    $ra = []; $nhan = $db->prepare("UPDATE lenh_train SET trang_thai='da_nhan', nhan_luc=? WHERE id=? AND trang_thai='cho'");
    foreach ($db->query("SELECT id,lenh,viec,dong_y FROM lenh_train WHERE trang_thai='cho' ORDER BY tao_luc, rowid")->fetchAll() as $r) {
        $nhan->execute([time(), $r['id']]); if ($nhan->rowCount()) $ra[] = ['id'=>$r['id'], 'lenh'=>$r['lenh'], 'viec'=>$r['viec'], 'dong_y'=>(bool)$r['dong_y']];
    }
    return ['lenh' => $ra, 'dang_xem' => time() - (int)hv_setting('train_xem', '0') < 30];
}

// ---------- Cài đặt (lưu trong CSDL, ngoài thư mục deploy) ----------
function hv_setting(string $k, string $default = ''): string {
    $st = hv_db()->prepare('SELECT value FROM settings WHERE key = ?'); $st->execute([$k]);
    $v = $st->fetchColumn(); return $v === false ? $default : (string)$v;
}
function hv_set_setting(string $k, string $v): void {
    hv_db()->prepare('INSERT INTO settings(key,value) VALUES(?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value')->execute([$k, $v]);
}

// ---------- Gợi ý điền việc bằng Gemini API ----------
const HV_TRIAGE_RULES = <<<'TXT'
Bạn là trợ lý phân loại việc cho Tuấn: giảng viên Khoa Địa chất (ĐH KHTN – ĐHQG-HCM), cũng dạy Toán/KHTN phổ thông, đang học văn bằng 2 CNTT, quản lý đề tài NCKH (vd T2025-03 mô hình hình học laser).
Nhiệm vụ: từ mô tả thô của một việc, điền các trường để giao cho đúng agent, tốn ít token Claude nhất.

group (nhóm việc): nghien-cuu (bài báo, literature review, dữ liệu địa chất, đề tài NCKH, hội nghị), giang-day (bài giảng, đề thi, bài tập, thực địa, điểm danh, sinh viên), edtech (code, web app, script, MCP, cài đặt phần mềm, repo), quan-ly (báo cáo, biểu mẫu, email, lịch, tài chính, hồ sơ).
who (giao cho) — chọn tuyến rẻ nhất đủ làm:
- notebooklm: đọc/tra cứu/tóm tắt tài liệu có sẵn trong notebook, trích dẫn, hỏi đáp trên tài liệu.
- gemini: viết nháp, dịch, tóm tắt văn bản gửi kèm, soạn đề/bài tập hàng loạt, việc lặp theo mẫu.
- antigravity: viết/sửa code, phát triển ứng dụng, đọc ảnh/PDF scan, phần cứng.
- ba-sau: việc soạn nháp hàng loạt trên GPU máy nhà (Thợ GPU, tiêu đề [GPU]), miễn phí: tóm tắt/phân loại/gắn nhãn hàng loạt (≥ 20 mục) bằng mô hình cục bộ, chép lời ghi âm/video (Whisper), chạy script, cài phần mềm.
- ba-sau-offline: thao tác ngắn trên máy PC nhà bằng mô hình cục bộ (0 token): tìm file, đọc/tóm tắt file, xếp/đổi tên/chuyển file vào thư mục, tạo file mới, mở app, xem trạng thái máy. Không ghi đè, không xoá, không chạy lệnh khi không có Tuấn.
- spark: việc theo lịch trong Gmail/Calendar/Drive (gom email, nhắc hạn, cập nhật bảng).
- claude: cần suy luận, lập luận, phản biện, duyệt chất lượng, viết phần khó nhất, quyết định thiết kế.
- co-van: chỉ khi mô tả nói rõ là vấn đề khó lặp lại, mâu thuẫn ưu tiên, cần quyết định chiến lược.
- tuan: việc chỉ Tuấn làm được (ký, họp, thanh toán, đăng nhập, cấp quyền, đi thực địa).
priority: 3 nếu có hạn ≤ 3 ngày, liên quan điểm/thi/nộp hồ sơ/deadline đề tài, hoặc chặn việc khác; 1 nếu "khi rảnh", ý tưởng, không hạn; còn lại 2.
due: YYYY-MM-DD nếu mô tả nêu hạn (hôm nay là {TODAY}, tuần này = thứ Sáu tuần này, cuối tháng = ngày cuối tháng); rỗng nếu không rõ.
title: ≤ 90 ký tự, bắt đầu bằng động từ, giữ mã đề tài/tên lớp nếu có.
desc: 2–5 dòng cho agent: đầu ra mong muốn (định dạng, độ dài), nguồn (notebook/file/link nếu nêu), giới hạn, tiêu chí đạt. Luôn kết bằng "Nộp theo khuôn KẾT QUẢ / VẤN ĐỀ / CẦN QUYẾT ĐỊNH ≤300 từ."
reason: 1 câu giải thích vì sao giao cho who đó.
Trả về JSON đúng schema, tiếng Việt, không thêm chữ ngoài JSON.
TXT;

// Gọi Gemini generateContent cho một model. Trả về [httpCode, json|null, curlErr, rawBody].
function hv_gemini_call(string $key, string $model, array $body, int $timeout = 60): array {
    if (str_contains($model, '2.5-flash')) $body['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 0]; // nhanh, khỏi bị quá giờ
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent');
    curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>$timeout, CURLOPT_CONNECTTIMEOUT=>15,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json', 'x-goog-api-key: '.$key],
        CURLOPT_POSTFIELDS=>json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)]);
    $r = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    return [$code, json_decode((string)$r, true), $err, (string)$r];
}
// Xếp hạng tên model văn bản dòng flash (hàm thuần, dễ kiểm thử).
// Giữ: gemini-X.Y-flash, gemini-X.Y-flash-lite, gemini-flash-latest, gemini-flash-lite-latest.
// Loại: preview/exp (hạn mức thấp), omni, image, tts, live, audio, embedding…
// Thứ tự: flash thường bản cao nhất → alias flash-latest → flash-lite bản cao nhất → flash-lite-latest.
function hv_gemini_rank(array $names): array {
    $keep = [];
    foreach ($names as $n) {
        $n = str_replace('models/', '', (string)$n);
        if (preg_match('/omni|image|tts|live|audio|embedding|robotics|learnlm|preview|exp|transcribe|translate/', $n)) continue;
        if (preg_match('/^gemini-(\d+(\.\d+)?)-flash(-lite)?$/', $n) || preg_match('/^gemini-flash(-lite)?-latest$/', $n)) $keep[] = $n;
    }
    $keep = array_values(array_unique($keep));
    usort($keep, function($a, $b) {
        $k = function($n) { $lite = str_contains($n, 'lite') ? 1 : 0; $alias = str_ends_with($n, '-latest') ? 1 : 0;
            $v = preg_match('/^gemini-(\d+(?:\.\d+)?)/', $n, $m) ? (float)$m[1] : 0; return [$lite, $alias, -$v, $n]; };
        return $k($a) <=> $k($b);
    });
    return $keep;
}
// Hỏi Google danh sách model key này gọi được.
function hv_gemini_models(string $key): array {
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models?pageSize=200');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HTTPHEADER=>['x-goog-api-key: '.$key], CURLOPT_TIMEOUT=>20, CURLOPT_CONNECTTIMEOUT=>10]);
    $r = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    $j = json_decode((string)$r, true);
    $names = [];
    foreach ($j['models'] ?? [] as $m) if (in_array('generateContent', $m['supportedGenerationMethods'] ?? [], true)) $names[] = (string)$m['name'];
    return ['code'=>$code, 'err'=>$err, 'error'=>$j['error']['message'] ?? '', 'status'=>$j['error']['status'] ?? '', 'models'=>hv_gemini_rank($names)];
}
const HV_GEMINI_FALLBACK = ['gemini-flash-latest', 'gemini-3.8-flash', 'gemini-3.5-flash', 'gemini-3.5-flash-lite', 'gemini-flash-lite-latest'];
// Tự chọn model: danh sách ứng viên theo thứ tự ưu tiên, lưu đệm trong ngày. Model chạy được lần trước đứng đầu.
function hv_gemini_candidates(string $key, bool $refresh = false): array {
    $cache = json_decode(hv_setting('gemini_auto', '{}'), true) ?: [];
    if (!$refresh && ($cache['day'] ?? '') === hv_today() && !empty($cache['models'])) $list = $cache['models'];
    else {
        $ls = hv_gemini_models($key);
        $list = ($ls['code'] === 200 && $ls['models']) ? $ls['models'] : HV_GEMINI_FALLBACK;
        hv_set_setting('gemini_auto', json_encode(['day'=>hv_today(), 'models'=>$list, 'from'=>($ls['code'] === 200 ? 'google' : 'fallback')]));
    }
    $ok = hv_setting('gemini_last_ok');
    if ($ok !== '' && in_array($ok, $list, true)) $list = array_values(array_unique(array_merge([$ok], $list)));
    return $list;
}
// Lời giải thích dễ hiểu cho lỗi Gemini.
function hv_gemini_explain(int $code, ?array $j, string $err, string $raw): string {
    if ($err !== '') return 'Không kết nối được tới Gemini (' . $err . '). Thử lại sau ít phút.';
    $msg = (string)($j['error']['message'] ?? mb_substr($raw, 0, 200)); $status = (string)($j['error']['status'] ?? '');
    $reason = ''; foreach ($j['error']['details'] ?? [] as $d) if (!empty($d['reason'])) $reason = (string)$d['reason'];
    if ($reason === 'API_KEY_INVALID' || stripos($msg, 'API key not valid') !== false) return 'Gemini API key không hợp lệ (sai, đã xoá hoặc dán thiếu). Tạo key mới ở aistudio.google.com/app/apikey rồi dán vào Cài đặt ⚙.';
    if ($code === 403 || $status === 'PERMISSION_DENIED') return 'Key không có quyền gọi Gemini (dự án Google Cloud chưa bật Generative Language API, hoặc key bị giới hạn IP/referrer). Chi tiết: ' . $msg;
    if ($code === 429 || $status === 'RESOURCE_EXHAUSTED') return 'Hết hạn mức Gemini của key này (gói miễn phí giới hạn theo phút/ngày). Đợi rồi thử lại, hoặc đổi model nhẹ hơn trong Cài đặt. Chi tiết: ' . $msg;
    if ($code === 400 && stripos($msg, 'location') !== false) return 'Gemini API không hỗ trợ vị trí máy chủ gửi yêu cầu. Chi tiết: ' . $msg;
    return 'Gemini trả lỗi ' . $code . ($status ? " ($status)" : '') . ': ' . $msg;
}

// Gọi Gemini, tự thử lần lượt các model ứng viên (model bị gỡ/không cấp cho key, hết hạn mức, quá tải → model kế tiếp).
function hv_gemini_generate(string $key, array $body, int $maxTries = 4, int $budgetSec = 50): array {
    $cands = hv_gemini_candidates($key); $tried = []; $last = null; $t0 = microtime(true); $refreshed = false;
    for ($i = 0; $i < count($cands) && count($tried) < $maxTries && microtime(true) - $t0 < $budgetSec; $i++) {
        $m = $cands[$i]; $tried[] = $m;
        [$code, $j, $err, $raw] = hv_gemini_call($key, $m, $body);
        $last = [$code, $j, $err, $raw];
        if ($code === 200) { hv_set_setting('gemini_last_ok', $m); return ['ok'=>true, 'model'=>$m, 'json'=>$j, 'tried'=>$tried]; }
        $msg = (string)($j['error']['message'] ?? '');
        $reason = ''; foreach ($j['error']['details'] ?? [] as $d) if (!empty($d['reason'])) $reason = (string)$d['reason'];
        if ($reason === 'API_KEY_INVALID' || stripos($msg, 'API key not valid') !== false || $code === 401) break; // key hỏng: đổi model vô ích
        if ($m === hv_setting('gemini_last_ok')) hv_set_setting('gemini_last_ok', '');
        $modelGone = $code === 404 || ($code === 400 && preg_match('/model|not found|not supported|no longer available|new users/i', $msg));
        if ($modelGone && !$refreshed) { $refreshed = true; // danh sách cũ: hỏi lại Google rồi chèn ứng viên mới
            foreach (hv_gemini_candidates($key, true) as $n) if (!in_array($n, $cands, true)) $cands[] = $n; }
        if ($err !== '' && stripos($err, 'timed out') !== false) break; // quá giờ: dừng kẻo trang treo
        if (!($modelGone || $code === 429 || $code === 403 || $code >= 500 || $err !== '')) break; // lỗi khác: dừng
    }
    return ['ok'=>false, 'last'=>$last, 'tried'=>$tried];
}

function hv_suggest(string $text, array $projects = []): array {
    @set_time_limit(150);
    $key = trim(hv_setting('gemini_api_key'));
    if ($key === '') throw new RuntimeException('Chưa có Gemini API key. Vào mục Cài đặt (⚙) để dán key.');
    $rules = str_replace('{TODAY}', hv_today(), HV_TRIAGE_RULES);
    if ($projects) $rules .= "\nDự án hiện có (projectId: tên): " . implode('; ', array_map(fn($p)=>$p['id'].': '.$p['name'], $projects)) . ". Chọn projectId nếu việc thuộc dự án nào, không thì rỗng.";
    $schema = ['type'=>'OBJECT','properties'=>[
        'title'=>['type'=>'STRING'],'group'=>['type'=>'STRING','enum'=>HV_GROUPS],'who'=>['type'=>'STRING','enum'=>HV_WHO],
        'priority'=>['type'=>'INTEGER'],'due'=>['type'=>'STRING'],'desc'=>['type'=>'STRING'],'projectId'=>['type'=>'STRING'],'reason'=>['type'=>'STRING']],
        'required'=>['title','group','who','priority','due','desc','reason']];
    $body = ['systemInstruction'=>['parts'=>[['text'=>$rules]]],
        'contents'=>[['role'=>'user','parts'=>[['text'=>"Việc thô: ".$text]]]],
        'generationConfig'=>['responseMimeType'=>'application/json','responseSchema'=>$schema,'temperature'=>0.2]];
    $g = hv_gemini_generate($key, $body);
    if (!$g['ok']) { [$code, $j, $err, $raw] = $g['last']; throw new RuntimeException(hv_gemini_explain($code, $j, $err, $raw) . ' (đã thử: ' . implode(', ', $g['tried']) . ')'); }
    $j = $g['json']; $used = $g['model'];

    $txt = '';
    foreach ($j['candidates'][0]['content']['parts'] ?? [] as $part) if (empty($part['thought']) && isset($part['text'])) $txt .= $part['text'];
    $txt = trim(preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($txt)));
    $out = json_decode($txt, true);
    if (!is_array($out)) {
        $fr = $j['candidates'][0]['finishReason'] ?? ($j['promptFeedback']['blockReason'] ?? '');
        throw new RuntimeException('Gemini không trả về JSON hợp lệ' . ($fr ? " (lý do dừng: $fr)" : '') . '. Thử bấm lại hoặc viết mô tả rõ hơn.');
    }
    $out['priority'] = max(1, min(3, (int)($out['priority'] ?? 2)));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($out['due'] ?? ''))) $out['due'] = '';
    if (!in_array($out['group'] ?? '', HV_GROUPS, true)) $out['group'] = 'quan-ly';
    if (!in_array($out['who'] ?? '', HV_WHO, true)) $out['who'] = 'claude';
    $usage = $j['usageMetadata']['totalTokenCount'] ?? 0;
    if ($usage) hv_log_usage(hv_today(), ['gemini_tokens'=>(int)$usage], 'suggest', true);
    $out['model'] = $used; $out['tokens'] = $usage;
    return $out;
}

// Kiểm tra key: hỏi lại danh sách model của key và gọi thử (tự chọn model).
function hv_gemini_test(): array {
    @set_time_limit(120);
    $key = trim(hv_setting('gemini_api_key'));
    if ($key === '') return ['ok'=>false, 'message'=>'Chưa có key. Dán key rồi bấm Lưu cài đặt trước.'];
    $ls = hv_gemini_models($key);
    if ($ls['code'] !== 200) return ['ok'=>false, 'step'=>'list', 'message'=>hv_gemini_explain($ls['code'], ['error'=>['message'=>$ls['error'],'status'=>$ls['status']]], $ls['err'], '')];
    hv_set_setting('gemini_auto', json_encode(['day'=>hv_today(), 'models'=>$ls['models'] ?: HV_GEMINI_FALLBACK, 'from'=>'google']));
    $g = hv_gemini_generate($key, ['contents'=>[['role'=>'user','parts'=>[['text'=>'Trả lời đúng một chữ: OK']]]]], 5, 80);
    $models = array_slice($ls['models'], 0, 8);
    if (!$g['ok']) { [$code, $j, $err, $raw] = $g['last']; return ['ok'=>false, 'step'=>'generate', 'models'=>$models, 'tried'=>$g['tried'], 'message'=>hv_gemini_explain($code, $j, $err, $raw)]; }
    return ['ok'=>true, 'model'=>$g['model'], 'models'=>$models, 'tried'=>$g['tried'], 'message'=>'Key hoạt động. Hộp việc tự chọn model ' . $g['model'] . '.'];
}
// Thông tin model tự chọn để hiện trong Cài đặt.
function hv_gemini_auto_info(): array {
    $c = json_decode(hv_setting('gemini_auto', '{}'), true) ?: [];
    return ['last_ok'=>hv_setting('gemini_last_ok'), 'candidates'=>array_slice($c['models'] ?? [], 0, 5), 'day'=>$c['day'] ?? ''];
}

// ---------- Duyệt kết quả agent ----------
// approve → xong; return → dang_lam, chèn ghi chú của Tuấn lên đầu mô tả để agent đọc ở phiên sau.
function hv_review_task(string $id, string $decision, string $note, string $actor): array {
    $t = hv_get_task($id);
    if (!$t) throw new RuntimeException('Không có việc này');
    $note = trim($note);
    if ($decision === 'approve') {
        $d = ['status'=>'xong'];
        if ($note !== '') $d['desc'] = '[Tuấn duyệt ' . date('d/m') . ': ' . $note . "]\n" . $t['desc'];
        $r = hv_update_task($id, $d, $actor); hv_log($actor, 'approve', $id, $note); return $r;
    }
    if ($decision === 'return') {
        if ($note === '') throw new RuntimeException('Ghi chú cần sửa gì trước khi trả lại');
        // Trả lại -> 'moi' (agent/Thợ GPU chỉ nhận việc Mới; trước đây để 'dang_lam' nên việc trả lại nằm im).
        // Việc từng giao ngay thì xếp lại vào hàng chờ của đúng agent đó.
        $r = hv_update_task($id, ['status'=>'moi', 'desc'=>'[Tuấn trả lại ' . date('d/m') . ': ' . $note . "]\n" . $t['desc']], $actor);
        if (($t['gapWho'] ?? '') !== '') {
            hv_db()->prepare("UPDATE tasks SET gap_at = ? WHERE id = ?")->execute([hv_now(), $id]);
            $r = hv_get_task($id);
        }
        hv_log($actor, 'return', $id, $note); return $r;
    }
    throw new RuntimeException('decision phải là approve hoặc return');
}

// ===================== OPPM — ma trận quản lý dự án một trang =====================
// Mỗi dự án có tối đa một kế hoạch OPPM (JSON). Trạng thái từng dòng tính từ lịch tuần
// và trạng thái các việc Hộp việc được gắn vào dòng đó.
const HV_OPPM_RACI = ['A','B','C'];

function hv_oppm_table(): void {
    static $ok = false; if ($ok) return;
    hv_db()->exec("CREATE TABLE IF NOT EXISTS oppm (project_id TEXT PRIMARY KEY, plan TEXT NOT NULL, updated_at TEXT, updated_by TEXT DEFAULT '')");
    $ok = true;
}

function hv_oppm_str(mixed $v, int $max): string { return mb_substr(trim((string)$v), 0, $max); }
function hv_oppm_key(mixed $v): string { return substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)$v), 0, 40); }

// Chuẩn hoá và kiểm tra kế hoạch; ném lỗi tiếng Việt nếu sai.
function hv_oppm_normalize(array $p): array {
    $start = (string)($p['start'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !strtotime($start)) throw new RuntimeException('start phải là ngày YYYY-MM-DD (thứ Hai của tuần 1)');
    $weeks = (int)($p['weeks'] ?? 0);
    if ($weeks < 1 || $weeks > 52) throw new RuntimeException('weeks phải từ 1 đến 52');
    $skip = array_values(array_unique(array_filter(array_map('intval', (array)($p['skipWeeks'] ?? [])), fn($w) => $w >= 1 && $w <= $weeks)));
    sort($skip);
    $objectives = []; $objIds = [];
    foreach (array_slice((array)($p['objectives'] ?? []), 0, 12) as $o) {
        $id = hv_oppm_key($o['id'] ?? ''); if ($id === '' || isset($objIds[$id])) continue;
        $objIds[$id] = true; $objectives[] = ['id' => $id, 'name' => hv_oppm_str($o['name'] ?? '', 200)];
    }
    $owners = []; $ownIds = [];
    foreach (array_slice((array)($p['owners'] ?? []), 0, 16) as $o) {
        $id = hv_oppm_key($o['id'] ?? ''); if ($id === '' || isset($ownIds[$id])) continue;
        $ownIds[$id] = true; $owners[] = ['id' => $id, 'name' => hv_oppm_str($o['name'] ?? $id, 40)];
    }
    $rows = []; $rowIds = [];
    foreach (array_slice((array)($p['rows'] ?? []), 0, 80) as $i => $r) {
        $id = hv_oppm_key($r['id'] ?? '') ?: 'r' . ($i + 1);
        while (isset($rowIds[$id])) $id .= 'x';
        $rowIds[$id] = true;
        $wk = array_values(array_unique(array_filter(array_map('intval', (array)($r['weeks'] ?? [])), fn($w) => $w >= 1 && $w <= $weeks))); sort($wk);
        $ms = [];
        foreach ((array)($r['milestones'] ?? []) as $m) {
            $w = (int)($m['week'] ?? 0); if ($w < 1 || $w > $weeks) continue;
            $ms[$w] = ['week' => $w, 'label' => hv_oppm_str($m['label'] ?? '', 30)];
        }
        ksort($ms);
        $raci = [];
        foreach ((array)($r['raci'] ?? []) as $k => $v) { $v = strtoupper((string)$v); if (isset($ownIds[$k]) && in_array($v, HV_OPPM_RACI, true)) $raci[$k] = $v; }
        $obj = array_values(array_filter(array_map('strval', (array)($r['obj'] ?? [])), fn($o) => isset($objIds[$o])));
        $tids = array_values(array_unique(array_filter(array_map(fn($t) => hv_oppm_key($t), (array)($r['taskIds'] ?? [])))));
        $rows[] = ['id' => $id, 'title' => hv_oppm_str($r['title'] ?? '', 200), 'obj' => $obj, 'weeks' => $wk, 'milestones' => array_values($ms),
                   'raci' => (object)$raci, 'taskIds' => array_slice($tids, 0, 20), 'done' => !empty($r['done'])];
    }
    $budget = [];
    foreach (array_slice((array)($p['budget'] ?? []), 0, 30) as $b) {
        $name = hv_oppm_str($b['name'] ?? '', 120); if ($name === '') continue;
        $budget[] = ['name' => $name, 'amount' => round((float)($b['amount'] ?? 0), 2), 'when' => hv_oppm_str($b['when'] ?? '', 40)];
    }
    $risks = [];
    foreach (array_slice((array)($p['risks'] ?? []), 0, 30) as $k) {
        $risk = hv_oppm_str($k['risk'] ?? '', 300); if ($risk === '') continue;
        $risks[] = ['risk' => $risk, 'action' => hv_oppm_str($k['action'] ?? '', 400)];
    }
    return ['start' => $start, 'weeks' => $weeks, 'skipWeeks' => $skip, 'unit' => hv_oppm_str($p['unit'] ?? 'triệu đồng', 30),
            'objectives' => $objectives, 'owners' => $owners, 'rows' => $rows, 'budget' => $budget, 'risks' => $risks,
            'note' => hv_oppm_str($p['note'] ?? '', 2000)];
}

// Trạng thái dòng: xong | chan | tre | den-han | dang | chua
function hv_oppm_row_status(array $r, int $cw, array $taskMap): array {
    $ts = array_values(array_filter(array_map(fn($id) => $taskMap[$id] ?? null, $r['taskIds'])));
    $n = count($ts); $done = count(array_filter($ts, fn($t) => $t['status'] === 'xong'));
    $all = array_merge($r['weeks'], array_column($r['milestones'], 'week'));
    $first = $all ? min($all) : 0; $last = $all ? max($all) : 0;
    if ($r['done'] || ($n > 0 && $done === $n)) $s = 'xong';
    elseif (array_filter($ts, fn($t) => $t['status'] === 'chan')) $s = 'chan';
    elseif ($last && $cw > $last) $s = 'tre';
    elseif ($last && $cw === $last) $s = 'den-han';
    elseif ($first && $cw >= $first) $s = 'dang';
    else $s = 'chua';
    return ['status' => $s, 'tasks' => $n, 'tasksDone' => $done, 'review' => count(array_filter($ts, fn($t) => $t['status'] === 'cho_duyet'))];
}

function hv_oppm_get(string $projectId): array {
    hv_oppm_table();
    $st = hv_db()->prepare('SELECT * FROM projects WHERE id = ?'); $st->execute([$projectId]);
    $proj = $st->fetch(); if (!$proj) throw new RuntimeException('Không có dự án ' . $projectId);
    $st = hv_db()->prepare('SELECT plan, updated_at, updated_by FROM oppm WHERE project_id = ?'); $st->execute([$projectId]);
    $row = $st->fetch();
    $plan = $row ? (json_decode($row['plan'], true) ?: null) : null;
    $tasks = hv_list_tasks(['projectId' => $projectId, 'includeDone' => true]);
    $taskMap = []; foreach ($tasks as $t) $taskMap[$t['id']] = $t;
    $out = ['project' => hv_project_out($proj), 'plan' => $plan, 'updatedAt' => $row['updated_at'] ?? '', 'updatedBy' => $row['updated_by'] ?? '',
            'today' => hv_today(), 'currentWeek' => 0, 'rows' => [],
            'tasks' => array_map(fn($t) => ['id' => $t['id'], 'title' => $t['title'], 'who' => $t['who'], 'status' => $t['status'], 'due' => $t['due']], $tasks)];
    if ($plan) {
        $cw = (int)floor((strtotime(hv_today()) - strtotime($plan['start'])) / 604800) + 1;
        $out['currentWeek'] = $cw;
        foreach ($plan['rows'] as $r) $out['rows'][$r['id']] = hv_oppm_row_status($r, $cw, $taskMap);
        $out['rows'] = (object)$out['rows'];
    }
    return $out;
}

function hv_oppm_set(string $projectId, array $plan, string $actor): array {
    hv_oppm_table();
    $st = hv_db()->prepare('SELECT 1 FROM projects WHERE id = ?'); $st->execute([$projectId]);
    if (!$st->fetchColumn()) throw new RuntimeException('Không có dự án ' . $projectId);
    $norm = hv_oppm_normalize($plan);
    hv_db()->prepare('INSERT INTO oppm(project_id, plan, updated_at, updated_by) VALUES(?,?,?,?)
        ON CONFLICT(project_id) DO UPDATE SET plan = excluded.plan, updated_at = excluded.updated_at, updated_by = excluded.updated_by')
        ->execute([$projectId, json_encode($norm, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), hv_now(), $actor]);
    hv_log($actor, 'oppm_set', '', $projectId . ' · ' . count($norm['rows']) . ' dòng');
    return hv_oppm_get($projectId);
}

// Gắn (hoặc gỡ) một việc Hộp việc vào một dòng OPPM.
function hv_oppm_link(string $projectId, string $rowId, string $taskId, bool $unlink, string $actor): array {
    $cur = hv_oppm_get($projectId);
    if (!$cur['plan']) throw new RuntimeException('Dự án chưa có kế hoạch OPPM');
    if (!hv_get_task($taskId)) throw new RuntimeException('Không có việc ' . $taskId);
    $plan = $cur['plan']; $found = false;
    foreach ($plan['rows'] as &$r) {
        if ($r['id'] !== $rowId) continue; $found = true;
        $r['taskIds'] = $unlink ? array_values(array_diff($r['taskIds'], [$taskId])) : array_values(array_unique([...$r['taskIds'], $taskId]));
    }
    unset($r);
    if (!$found) throw new RuntimeException('Không có dòng ' . $rowId);
    return hv_oppm_set($projectId, $plan, $actor);
}

// Chỉ mục OPPM cho Hộp việc: việc nào nằm ở dòng nào, dự án nào đã có kế hoạch.
function hv_oppm_index(): array {
    hv_oppm_table();
    $plans = []; $tasks = [];
    foreach (hv_db()->query('SELECT project_id, plan FROM oppm') as $r) {
        $p = json_decode($r['plan'], true); if (!$p) continue;
        $plans[$r['project_id']] = ['rows' => count($p['rows'] ?? []), 'start' => $p['start'] ?? '', 'weeks' => (int)($p['weeks'] ?? 0)];
        foreach (($p['rows'] ?? []) as $i => $row)
            foreach (($row['taskIds'] ?? []) as $tid)
                $tasks[$tid][] = ['projectId' => $r['project_id'], 'rowId' => $row['id'], 'rowNo' => $i + 1, 'title' => $row['title']];
    }
    return ['plans' => (object)$plans, 'tasks' => (object)$tasks];
}

// ---------- Giám sát: sổ gọi model trên máy nhà (trạm đếm Ollama đẩy lên ~1 phút/lần) ----------
const HV_GIAM_SAT_KHOA = ['dem', 'tong_hop', 'gan_day', 'may', 'train'];   // train: tiến độ huấn luyện (GPU bận mà không qua Ollama)
function hv_giam_sat_gui(array $goi, string $actor): array {
    $goi = array_intersect_key($goi, array_flip(HV_GIAM_SAT_KHOA));
    $j = json_encode($goi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($j === false || strlen($j) > 500000) throw new RuntimeException('Gói giám sát quá lớn hoặc hỏng');
    hv_set_setting('giam_sat', $j);
    hv_set_setting('giam_sat_luc', hv_now());
    hv_set_setting('giam_sat_tu', mb_substr($actor, 0, 40));
    return ['ok' => true, 'luc' => hv_now()];
}
/** Gói giám sát mới nhất; mất kết nối khi quá 5 phút không nhận gói mới. */
function hv_giam_sat(): array {
    $j = hv_setting('giam_sat'); $luc = hv_setting('giam_sat_luc');
    $tuoi = $luc !== '' ? time() - strtotime($luc) : null;
    return ['goi' => $j !== '' ? json_decode($j, true) : null, 'luc' => $luc, 'tuoi' => $tuoi,
            'tu' => hv_setting('giam_sat_tu'), 'matKetNoi' => $tuoi === null || $tuoi > 300];
}

// ---------- Bàn làm việc từ xa: hàng đợi yêu cầu, trạm chuyển tiếp trên máy nhà lấy về chạy rồi trả kết quả ----------
// Trạm chỉ chạy đúng các loại trong danh sách này (trạm có danh sách riêng, là nơi quyết định cuối).
const HV_BAN_LOAI = ['chat','kiem','giao_viec','viec_ds','viec_xem','viec_dung','trang_thai','nlm_ds','skills','bo_nao_bat'];
const HV_BAN_STREAM = ['chat','kiem'];

function hv_ban_migrate(): void {
    static $xong = false; if ($xong) return; $xong = true;
    hv_db()->exec("CREATE TABLE IF NOT EXISTS ban_yc (
        id TEXT PRIMARY KEY, loai TEXT NOT NULL, tham_so TEXT DEFAULT '{}', trang_thai TEXT DEFAULT 'cho',
        ket_qua TEXT DEFAULT '', ma INTEGER DEFAULT 0, tao_luc TEXT, nhan_luc TEXT DEFAULT '', cap_nhat_luc TEXT DEFAULT '', xong_luc TEXT DEFAULT '')");
    hv_db()->exec("CREATE INDEX IF NOT EXISTS i_ban_tt ON ban_yc(trang_thai, tao_luc)");
}
function hv_ban_out(array $r): array {
    return ['id'=>$r['id'], 'loai'=>$r['loai'], 'trangThai'=>$r['trang_thai'], 'ma'=>(int)$r['ma'],
            'ketQua'=>$r['ket_qua'] !== '' ? json_decode($r['ket_qua'], true) : null,
            'taoLuc'=>$r['tao_luc'], 'nhanLuc'=>$r['nhan_luc'], 'capNhatLuc'=>$r['cap_nhat_luc'], 'xongLuc'=>$r['xong_luc']];
}
/** Giao diện gửi một yêu cầu cho máy nhà. */
function hv_ban_gui(string $loai, array $thamSo, string $actor): array {
    hv_ban_migrate();
    if (!in_array($loai, HV_BAN_LOAI, true)) throw new RuntimeException('Loại yêu cầu không hợp lệ');
    $j = json_encode($thamSo, JSON_UNESCAPED_UNICODE);
    if ($j === false || strlen($j) > 300000) throw new RuntimeException('Yêu cầu quá dài (tối đa ~300 KB)');
    $db = hv_db();
    $db->prepare("DELETE FROM ban_yc WHERE tao_luc < ?")->execute([date('c', time() - 7 * 86400)]);
    $id = hv_id('b');
    $db->prepare("INSERT INTO ban_yc(id,loai,tham_so,trang_thai,tao_luc) VALUES(?,?,?,?,?)")->execute([$id, $loai, $j, 'cho', hv_now()]);
    hv_set_setting('ban_ui_luc', (string)time());
    if (in_array($loai, ['chat','kiem','giao_viec','viec_dung'], true)) hv_log($actor, 'ban_' . $loai, '', mb_substr($j, 0, 160));
    return ['id' => $id];
}
/** Giao diện xem tiến độ (gọi ~1,5 giây/lần khi đang chờ). */
function hv_ban_xem(string $id): ?array {
    hv_ban_migrate();
    hv_set_setting('ban_ui_luc', (string)time());
    $st = hv_db()->prepare("SELECT * FROM ban_yc WHERE id = ?"); $st->execute([$id]);
    $r = $st->fetch(); return $r ? hv_ban_out($r) : null;
}
function hv_ban_huy(string $id): array {
    hv_ban_migrate();
    hv_db()->prepare("UPDATE ban_yc SET trang_thai='huy', xong_luc=? WHERE id=? AND trang_thai IN ('cho','dang')")->execute([hv_now(), $id]);
    return ['ok' => true];
}
/** Trạng thái trạm chuyển tiếp: trực tuyến nếu vừa hỏi việc trong 60 giây. */
function hv_ban_tram(): array {
    $l = (int)hv_setting('ban_tram_luc', '0');
    return ['tramLuc' => $l ? date('c', $l) : '', 'tuoi' => $l ? time() - $l : null, 'trucTuyen' => $l > 0 && time() - $l <= 60];
}
/** Trạm trên máy nhà lấy tối đa $toiDa yêu cầu đang chờ. 'nhanh' = giao diện đang mở (hỏi lại sau ~1,5 giây thay vì ~15 giây). */
function hv_ban_lay(int $toiDa): array {
    hv_ban_migrate();
    $db = hv_db(); $now = hv_now();
    hv_set_setting('ban_tram_luc', (string)time());
    // yêu cầu chờ quá 10 phút: máy nhà không nhận kịp → báo lỗi; đang chạy mà 30 phút không cập nhật → coi như hỏng
    $db->prepare("UPDATE ban_yc SET trang_thai='loi', ket_qua=?, xong_luc=? WHERE trang_thai='cho' AND tao_luc < ?")
       ->execute([json_encode(['loi'=>'Hết hạn: máy nhà không nhận yêu cầu trong 10 phút'], JSON_UNESCAPED_UNICODE), $now, date('c', time() - 600)]);
    $db->prepare("UPDATE ban_yc SET trang_thai='loi', xong_luc=? WHERE trang_thai='dang' AND COALESCE(NULLIF(cap_nhat_luc,''), nhan_luc) < ?")
       ->execute([$now, date('c', time() - 1800)]);
    $st = $db->prepare("SELECT * FROM ban_yc WHERE trang_thai='cho' ORDER BY tao_luc ASC LIMIT ?");
    $st->bindValue(1, max(1, min(8, $toiDa)), PDO::PARAM_INT); $st->execute();
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $u = $db->prepare("UPDATE ban_yc SET trang_thai='dang', nhan_luc=? WHERE id=? AND trang_thai='cho'");
        $u->execute([$now, $r['id']]);
        if ($u->rowCount() === 1) $out[] = ['id'=>$r['id'], 'loai'=>$r['loai'], 'thamSo'=>json_decode($r['tham_so'], true) ?: new stdClass()];
    }
    $ui = (int)hv_setting('ban_ui_luc', '0');
    return ['yeuCau' => $out, 'nhanh' => $ui > 0 && time() - $ui <= 180];
}
/** Trạm gửi kết quả (dở dang hoặc cuối). Trả về huy=true nếu Tuấn đã bấm huỷ, để trạm dừng. */
function hv_ban_tra(string $id, string $trangThai, $ketQua, int $ma): array {
    hv_ban_migrate();
    if (!in_array($trangThai, ['dang','xong','loi'], true)) throw new RuntimeException('trangThai phải là dang|xong|loi');
    $j = json_encode($ketQua, JSON_UNESCAPED_UNICODE);
    if ($j === false || strlen($j) > 2000000) $j = json_encode(['loi'=>'Kết quả quá lớn'], JSON_UNESCAPED_UNICODE);
    $db = hv_db();
    $st = $db->prepare("SELECT trang_thai FROM ban_yc WHERE id=?"); $st->execute([$id]); $tt = $st->fetchColumn();
    if ($tt === false) return ['huy' => true, 'loi' => 'không có yêu cầu này'];
    if ($tt === 'huy') return ['huy' => true];
    $db->prepare("UPDATE ban_yc SET trang_thai=?, ket_qua=?, ma=?, cap_nhat_luc=?, xong_luc=? WHERE id=?")
       ->execute([$trangThai, $j, $ma, hv_now(), $trangThai === 'dang' ? '' : hv_now(), $id]);
    hv_set_setting('ban_tram_luc', (string)time());
    return ['huy' => false];
}
// ---------- Ba Sáu offline trên web (tab "Ba Sáu offline") ----------
// Trang ghi lệnh vào bso_lenh; trạm ba-sau-offline/tram_hop_viec.pyw trên máy nhà hỏi lấy (MCP bso_lay),
// chạy trên GPU rồi gửi diễn biến về bso_tin và trạng thái vào setting bso_tt (MCP bso_bao). Máy nhà không mở cổng nào.
// Lệnh chỉ là danh sách cố định; việc thầy gõ được trạm đưa cho mô hình cục bộ, công cụ của trạm tự chặn vùng cấm
// và hỏi lại (hộp Có/Không trên trang) trước mọi thao tác rủi ro.
const HV_BSO_LENH = ['gui','tiep','dung','hoan_tac','moi','tra_loi'];
const HV_BSO_TIN = ['tl','buoc','kq','he','loi'];

function hv_bso_migrate(): void {
    static $xong = false; if ($xong) return; $xong = true;
    hv_db()->exec("CREATE TABLE IF NOT EXISTS bso_lenh (id INTEGER PRIMARY KEY AUTOINCREMENT, lenh TEXT NOT NULL,
        tham_so TEXT DEFAULT '{}', trang_thai TEXT DEFAULT 'cho', tao_luc TEXT)");
    hv_db()->exec("CREATE TABLE IF NOT EXISTS bso_tin (id INTEGER PRIMARY KEY AUTOINCREMENT, loai TEXT NOT NULL,
        noi_dung TEXT DEFAULT '', luc TEXT)");
}
/** Trang gửi một lệnh cho Ba Sáu offline. */
function hv_bso_gui(string $lenh, array $ts, string $actor): array {
    hv_bso_migrate();
    if (!in_array($lenh, HV_BSO_LENH, true)) throw new RuntimeException('Lệnh không hợp lệ');
    $db = hv_db();
    $tuyChon = ['nghiKy' => !empty($ts['nghiKy']), 'canThan' => !empty($ts['canThan'])];
    if ($lenh === 'gui') {
        $v = trim((string)($ts['viec'] ?? ''));
        if ($v === '') throw new RuntimeException('Chưa gõ việc cần làm');
        if (mb_strlen($v) > 4000) throw new RuntimeException('Việc quá dài (tối đa 4000 ký tự)');
        $ts = ['viec' => $v] + $tuyChon;
        $db->prepare("INSERT INTO bso_tin(loai,noi_dung,luc) VALUES('thay',?,?)")->execute([$v, hv_now()]);
        hv_log($actor, 'bso_gui', '', mb_substr($v, 0, 160));
    } elseif ($lenh === 'tiep') { $ts = $tuyChon; }
    elseif ($lenh === 'tra_loi') { $ts = ['co' => !empty($ts['co'])]; }
    else { $ts = []; }
    if ($lenh === 'moi') $db->exec("DELETE FROM bso_tin");
    $db->prepare("DELETE FROM bso_lenh WHERE tao_luc < ?")->execute([date('c', time() - 86400)]);
    $db->prepare("INSERT INTO bso_lenh(lenh,tham_so,trang_thai,tao_luc) VALUES(?,?,'cho',?)")
       ->execute([$lenh, json_encode($ts, JSON_UNESCAPED_UNICODE), hv_now()]);
    hv_set_setting('bso_ui_luc', (string)time());
    return ['ok' => true];
}
/** Trang xem diễn biến mới (sau id $sau; 0 = 200 dòng gần nhất) + trạng thái + trạm còn kết nối không. */
function hv_bso_xem(int $sau): array {
    hv_bso_migrate();
    hv_set_setting('bso_ui_luc', (string)time());
    $db = hv_db();
    if ($sau <= 0) $st = $db->query("SELECT * FROM (SELECT * FROM bso_tin ORDER BY id DESC LIMIT 200) ORDER BY id ASC");
    else { $st = $db->prepare("SELECT * FROM bso_tin WHERE id > ? ORDER BY id ASC LIMIT 500"); $st->execute([$sau]); }
    $tin = array_map(fn($r) => ['id' => (int)$r['id'], 'loai' => $r['loai'], 'noiDung' => $r['noi_dung'], 'luc' => $r['luc']], $st->fetchAll());
    $l = (int)hv_setting('bso_tram_luc', '0');
    return ['tin' => $tin, 'tt' => json_decode(hv_setting('bso_tt', '{}'), true) ?: new stdClass(),
            'tram' => ['trucTuyen' => $l > 0 && time() - $l <= 45, 'tuoi' => $l ? time() - $l : null]];
}
/** Trạm lấy các lệnh đang chờ. nhanh = trang đang mở (hỏi lại sau ~2 giây thay vì ~15 giây). */
function hv_bso_lay(): array {
    hv_bso_migrate();
    $db = hv_db();
    hv_set_setting('bso_tram_luc', (string)time());
    $db->prepare("UPDATE bso_lenh SET trang_thai='het' WHERE trang_thai='cho' AND tao_luc < ?")->execute([date('c', time() - 600)]);
    $out = [];
    foreach ($db->query("SELECT * FROM bso_lenh WHERE trang_thai='cho' ORDER BY id ASC LIMIT 20")->fetchAll() as $r) {
        $u = $db->prepare("UPDATE bso_lenh SET trang_thai='da' WHERE id=? AND trang_thai='cho'");
        $u->execute([$r['id']]);
        if ($u->rowCount() === 1) $out[] = ['id' => (int)$r['id'], 'lenh' => $r['lenh'], 'thamSo' => json_decode($r['tham_so'], true) ?: new stdClass()];
    }
    $ui = (int)hv_setting('bso_ui_luc', '0');
    return ['lenh' => $out, 'nhanh' => $ui > 0 && time() - $ui <= 180];
}
/** Trạm gửi diễn biến (tin[]) và trạng thái (tt: trangThai ranh|dang_lam|hoi|loi, cauHoi, conViec, ghiChu). */
function hv_bso_bao(array $tin, array $tt): array {
    hv_bso_migrate();
    $db = hv_db(); $now = hv_now();
    $st = $db->prepare("INSERT INTO bso_tin(loai,noi_dung,luc) VALUES(?,?,?)");
    foreach (array_slice($tin, 0, 200) as $t) {
        $loai = (string)($t['loai'] ?? 'he'); if (!in_array($loai, HV_BSO_TIN, true)) $loai = 'he';
        $st->execute([$loai, mb_substr((string)($t['noiDung'] ?? ''), 0, 6000), $now]);
    }
    $db->exec("DELETE FROM bso_tin WHERE id <= (SELECT MAX(id) FROM bso_tin) - 2000");
    if ($tt) {
        $s = (string)($tt['trangThai'] ?? 'ranh'); if (!in_array($s, ['ranh','dang_lam','hoi','loi'], true)) $s = 'loi';
        hv_set_setting('bso_tt', json_encode(['trangThai' => $s, 'cauHoi' => mb_substr((string)($tt['cauHoi'] ?? ''), 0, 1500),
            'conViec' => !empty($tt['conViec']), 'ghiChu' => mb_substr((string)($tt['ghiChu'] ?? ''), 0, 200), 'luc' => $now], JSON_UNESCAPED_UNICODE));
    }
    hv_set_setting('bso_tram_luc', (string)time());
    return ['ok' => true];
}
