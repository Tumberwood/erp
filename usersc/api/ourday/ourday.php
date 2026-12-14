<?php
/**
 * OurDay Online API (final contoh)
 * Taruh di: usersc/api/ourday/ourday.php (sesuaikan folder "ourday" jika berbeda)
 *
 * Path include di bawah mengikuti struktur:
 *   usersc/api/ourday/ourday.php
 *   -> ../../../users/init.php
 *   -> ../../../usersc/lib/DataTables.php
 *   -> ../../../usersc/helpers/datatables_fn_debug.php
 *   -> ../../../usersc/vendor/autoload.php
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../../../users/init.php';
require_once __DIR__ . '/../../../usersc/lib/DataTables.php';
require_once __DIR__ . '/../../../usersc/helpers/datatables_fn_debug.php';
require_once __DIR__ . '/../../../usersc/vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

define('OURDAY_API_SECRET', 'GANTI_DENGAN_SECRET_RANDOM_YANG_PANJANG');
define('OURDAY_TOKEN_EXPIRE', 604800); // 7 hari

final class OurDayApi
{
    private function query($sql)
    {
        global $db;
        return $db->raw()->exec($sql);
    }

    private function rows($sql)
    {
        $q = $this->query($sql);
        return $q->fetchAll();
    }

    private function sqlString($value)
    {
        return "'" . str_replace("'", "''", (string)$value) . "'";
    }

    private function response($status, $message, $data = null, $httpCode = 200)
    {
        http_response_code($httpCode);
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function input()
    {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return $json;
        }
        return $_POST;
    }

    private function headers()
    {
        if (function_exists('getallheaders')) {
            return getallheaders();
        }
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] = $value;
            }
        }
        return $headers;
    }

    private function createToken(int $accountId): string
    {
        $payload = [
            'wid' => $accountId,
            'exp' => time() + OURDAY_TOKEN_EXPIRE,
        ];
        $encoded = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, OURDAY_API_SECRET);
        return $encoded . '.' . $sig;
    }

    private function authenticate(): int
    {
        $headers = $this->headers();
        $authorization = null;
        foreach ($headers as $k => $v) {
            if (strtolower($k) === 'authorization') {
                $authorization = $v;
                break;
            }
        }
        if (!$authorization) {
            $this->response(0, 'Authorization token tidak ditemukan.', null, 401);
        }
        if (!preg_match('/Bearer\s+(.+)/i', $authorization, $m)) {
            $this->response(0, 'Format token tidak valid.', null, 401);
        }
        $token = trim($m[1]);
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            $this->response(0, 'Token tidak valid.', null, 401);
        }
        [$encoded, $signature] = $parts;
        $expected = hash_hmac('sha256', $encoded, OURDAY_API_SECRET);
        if (!hash_equals($expected, $signature)) {
            $this->response(0, 'Signature token tidak valid.', null, 401);
        }
        $payloadEncoded = strtr($encoded, '-_', '+/');
        $pad = strlen($payloadEncoded) % 4;
        if ($pad > 0) {
            $payloadEncoded .= str_repeat('=', 4 - $pad);
        }
        $payload = json_decode(base64_decode($payloadEncoded), true);
        if (!is_array($payload) || empty($payload['wid']) || empty($payload['exp'])) {
            $this->response(0, 'Payload token tidak valid.', null, 401);
        }
        if ((int)$payload['exp'] < time()) {
            $this->response(0, 'Token kedaluwarsa.', null, 401);
        }
        return (int)$payload['wid'];
    }

    public function register(): void
    {
        $in = $this->input();
        $email = trim((string)($in['email'] ?? $in['username'] ?? ''));
        $password = (string)($in['password'] ?? '');
        if ($email === '' || $password === '') {
            $this->response(0, 'Email dan password wajib diisi.', null, 400);
        }
        if (strlen($password) < 6) {
            $this->response(0, 'Password minimal 6 karakter.', null, 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->response(0, 'Format email tidak valid.', null, 400);
        }
        $emailSQL = $this->sqlString($email);
        $exists = $this->rows("SELECT id FROM od_accounts WHERE email = {$emailSQL} LIMIT 1");
        if (!empty($exists)) {
            $this->response(0, 'Email sudah terdaftar.', null, 409);
        }
        $passSQL = $this->sqlString($password);
        $this->query("INSERT INTO od_accounts (email, password, partner_one, partner_two, target_amount, wedding_date, city) VALUES ({$emailSQL}, {$passSQL}, '', '', 0, NULL, '')");
        $rows = $this->rows("SELECT id,email,password,partner_one,partner_two,target_amount,wedding_date,city FROM od_accounts WHERE email = {$emailSQL} LIMIT 1");
        $acc = $rows[0] ?? null;
        if (!$acc) {
            $this->response(0, 'Gagal membuat akun.', null, 500);
        }
        $token = $this->createToken((int)$acc['id']);
        unset($acc['password']);
        $this->response(1, 'Akun berhasil dibuat.', [
            'token' => $token,
            'profile' => [
                'partner_one' => (string)($acc['partner_one'] ?? ''),
                'partner_two' => (string)($acc['partner_two'] ?? ''),
                'target_amount' => (int)($acc['target_amount'] ?? 0),
                'wedding_date' => $acc['wedding_date'] ?: null,
                'city' => (string)($acc['city'] ?? ''),
            ],
        ]);
    }

    public function login(): void
    {
        $in = $this->input();
        $email = trim((string)($in['email'] ?? $in['username'] ?? ''));
        $password = (string)($in['password'] ?? '');
        if ($email === '' || $password === '') {
            $this->response(0, 'Email/username dan password wajib diisi.', null, 400);
        }
        $emailSQL = $this->sqlString($email);
        $rows = $this->rows("SELECT id,email,password,partner_one,partner_two,target_amount,wedding_date,city FROM od_accounts WHERE email = {$emailSQL} LIMIT 1");
        $acc = $rows[0] ?? null;
        if (!$acc) {
            $this->response(0, 'Email atau password salah.', null, 401);
        }
        $stored = (string)($acc['password'] ?? '');
        if (!hash_equals($stored, $password)) {
            $this->response(0, 'Email atau password salah.', null, 401);
        }
        $token = $this->createToken((int)$acc['id']);
        unset($acc['password']);
        $this->response(1, 'Login berhasil.', [
            'token' => $token,
            'profile' => [
                'partner_one' => (string)($acc['partner_one'] ?? ''),
                'partner_two' => (string)($acc['partner_two'] ?? ''),
                'target_amount' => (int)($acc['target_amount'] ?? 0),
                'wedding_date' => $acc['wedding_date'] ?: null,
                'city' => (string)($acc['city'] ?? ''),
            ],
        ]);
    }

    public function get_profile(): void
    {
        $wid = $this->authenticate();
        $rows = $this->rows("SELECT partner_one,partner_two,target_amount,wedding_date,city FROM od_accounts WHERE id={$wid} LIMIT 1");
        $acc = $rows[0] ?? null;
        if (!$acc) {
            $this->response(0, 'Akun tidak ditemukan.', null, 404);
        }
        $trows = $this->rows("SELECT COALESCE(SUM(amount),0) AS stx FROM od_transactions WHERE wedding_id={$wid}");
        $sumTx = (int)($trows[0]['stx'] ?? 0);
        $brows = $this->rows("SELECT COALESCE(SUM(paid),0) AS spaid, COALESCE(SUM(budget),0) AS sbudget FROM od_budget_items WHERE wedding_id={$wid}");
        $b = $brows[0] ?? ['spaid' => 0, 'sbudget' => 0];
        $sumPaid = (int)($b['spaid'] ?? 0);
        $sumBudget = (int)($b['sbudget'] ?? 0);
        $targetAmount = (int)($acc['target_amount'] ?? 0);
        $weddingDate = $acc['wedding_date'] ?: null;
        $remaining = max($targetAmount - $sumTx, 0);
        $monthsLeft = 1;
        if ($weddingDate) {
            $today = new DateTime('today');
            $wd = DateTime::createFromFormat('Y-m-d', substr((string)$weddingDate, 0, 10));
            if ($wd) {
                $diffDays = (int)$today->diff($wd)->format('%r%a');
                if ($diffDays <= 0) {
                    $monthsLeft = 1;
                } else {
                    $monthsLeft = (int)ceil($diffDays / 30.4);
                    if ($monthsLeft < 1) {
                        $monthsLeft = 1;
                    }
                }
            }
        }
        $perMonth = $remaining <= 0 ? 0 : (int)ceil($remaining / $monthsLeft);
        $percent = $targetAmount > 0 ? ($sumTx / $targetAmount) * 100.0 : 0.0;
        $this->response(1, 'OK', [
            'partner_one' => (string)($acc['partner_one'] ?? ''),
            'partner_two' => (string)($acc['partner_two'] ?? ''),
            'target_amount' => $targetAmount,
            'wedding_date' => $weddingDate,
            'city' => (string)($acc['city'] ?? ''),
            'summary' => [
                'total_income' => 0,
                'total_expense' => 0,
                'fund_collected' => $sumTx,
                'percent' => $percent,
                'remaining_target' => $remaining,
                'budget_paid_sum' => $sumPaid,
                'budget_sum' => $sumBudget,
                'per_month' => $perMonth,
                'months_left' => $monthsLeft,
            ],
        ]);
    }

    public function save_profile(): void
    {
        $wid = $this->authenticate();
        $in = $this->input();
        $p1 = $this->sqlString($in['partner_one'] ?? '');
        $p2 = $this->sqlString($in['partner_two'] ?? '');
        $target = (int)($in['target_amount'] ?? 0);
        $city = $this->sqlString($in['city'] ?? '');
        $wd = $in['wedding_date'] ?? null;
        $wdSql = ($wd === '' || $wd === null) ? 'NULL' : $this->sqlString($wd);
        $this->query("UPDATE od_accounts SET partner_one={$p1},partner_two={$p2},target_amount={$target},wedding_date={$wdSql},city={$city} WHERE id={$wid}");
        $this->response(1, 'Tersimpan.');
    }

    public function get_transactions(): void
    {
        $wid = $this->authenticate();
        $rows = $this->rows("SELECT id,title,type,amount,category,date,contributor,note FROM od_transactions WHERE wedding_id={$wid} ORDER BY date DESC, id DESC");
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int)$r['id'],
                'title' => (string)$r['title'],
                'type' => (string)$r['type'],
                'amount' => (int)$r['amount'],
                'category' => (string)$r['category'],
                'date' => (string)$r['date'],
                'contributor' => (string)$r['contributor'],
                'note' => (string)$r['note'],
            ];
        }
        $this->response(1, 'OK', $out);
    }

    public function save_transaction(): void
    {
        $wid = $this->authenticate();
        $in = $this->input();
        $id = (int)($in['id'] ?? 0);
        $title = $this->sqlString($in['title'] ?? '');
        $type = $this->sqlString($in['type'] ?? 'expense');
        $amount = (int)($in['amount'] ?? 0);
        $category = $this->sqlString($in['category'] ?? 'lainnya');
        $date = $this->sqlString($in['date'] ?? date('c'));
        $contributor = $this->sqlString($in['contributor'] ?? 'Bersama');
        $note = $this->sqlString($in['note'] ?? '');
        if ($id > 0) {
            $this->query("UPDATE od_transactions SET title={$title},type={$type},amount={$amount},category={$category},date={$date},contributor={$contributor},note={$note} WHERE id={$id} AND wedding_id={$wid}");
        } else {
            $this->query("INSERT INTO od_transactions (wedding_id,title,type,amount,category,date,contributor,note) VALUES ({$wid},{$title},{$type},{$amount},{$category},{$date},{$contributor},{$note})");
        }
        $this->response(1, 'Tersimpan.');
    }

    public function delete_transaction(): void
    {
        $wid = $this->authenticate();
        $in = $this->input();
        $id = (int)($in['id'] ?? 0);
        $this->query("DELETE FROM od_transactions WHERE id={$id} AND wedding_id={$wid}");
        $this->response(1, 'Terhapus.');
    }

    public function get_budget_items(): void
    {
        $wid = $this->authenticate();
        $rows = $this->rows("SELECT id,category,name,budget,paid,due_date,note,done,created_at FROM od_budget_items WHERE wedding_id={$wid} ORDER BY category ASC, id ASC");
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int)$r['id'],
                'category' => (string)$r['category'],
                'name' => (string)$r['name'],
                'budget' => (int)$r['budget'],
                'paid' => (int)$r['paid'],
                'due_date' => $r['due_date'] ?: null,
                'note' => (string)$r['note'],
                'done' => (int)$r['done'] === 1,
                'created_at' => (string)$r['created_at'],
            ];
        }
        $this->response(1, 'OK', $out);
    }

    public function save_budget_item(): void
    {
        $wid = $this->authenticate();
        $in = $this->input();
        $id = (int)($in['id'] ?? 0);
        $category = $this->sqlString($in['category'] ?? 'lainnya');
        $name = $this->sqlString($in['name'] ?? '');
        $budget = (int)($in['budget'] ?? 0);
        $paid = (int)($in['paid'] ?? 0);
        $due = $in['due_date'] ?? null;
        $dueSql = ($due === '' || $due === null) ? 'NULL' : $this->sqlString($due);
        $note = $this->sqlString($in['note'] ?? '');
        $done = !empty($in['done']) ? 1 : 0;
        if ($id > 0) {
            $this->query("UPDATE od_budget_items SET category={$category},name={$name},budget={$budget},paid={$paid},due_date={$dueSql},note={$note},done={$done} WHERE id={$id} AND wedding_id={$wid}");
        } else {
            $created = $this->sqlString($in['created_at'] ?? date('Y-m-d H:i:s'));
            $this->query("INSERT INTO od_budget_items (wedding_id,category,name,budget,paid,due_date,note,done,created_at) VALUES ({$wid},{$category},{$name},{$budget},{$paid},{$dueSql},{$note},{$done},{$created})");
        }
        $this->response(1, 'Tersimpan.');
    }

    public function delete_budget_item(): void
    {
        $wid = $this->authenticate();
        $in = $this->input();
        $id = (int)($in['id'] ?? 0);
        $this->query("DELETE FROM od_budget_items WHERE id={$id} AND wedding_id={$wid}");
        $this->response(1, 'Terhapus.');
    }

    public function add_template_items(): void
    {
        $wid = $this->authenticate();
        $templates = [
            ['venue', 'Sewa venue & akad', 'Termasuk gedung, kursi, dan biaya kebersihan.'],
            ['catering', 'Katering tamu', 'Hitung per pax, plus food stall bila ada.'],
            ['dekorasi', 'Dekorasi akad & resepsi', 'Bunga, backdrop, dan pencahayaan.'],
            ['busana', 'Busana & rias pengantin', 'Akad, resepsi, dan rias keluarga inti.'],
            ['fotografi', 'Foto & video', 'Tim dokumentasi, album, dan cinematic video.'],
            ['undangan', 'Undangan & souvenir', 'Cetak undangan, amplop, dan tanda terima kasih.'],
            ['mahar', 'Cincin & mahar', 'Cincin nikah dan mahar yang disepakati.'],
            ['lainnya', 'Dana cadangan', '10% dari total anggaran untuk hal tak terduga.'],
        ];
        $now = $this->sqlString(date('Y-m-d H:i:s'));
        foreach ($templates as $t) {
            $c = $this->sqlString($t[0]);
            $n = $this->sqlString($t[1]);
            $note = $this->sqlString($t[2]);
            $this->query("INSERT INTO od_budget_items (wedding_id,category,name,budget,paid,note,done,created_at) VALUES ({$wid},{$c},{$n},0,0,{$note},0,{$now})");
        }
        $this->response(1, 'Template ditambahkan.');
    }

    public function clear_all(): void
    {
        $wid = $this->authenticate();
        $this->query("DELETE FROM od_transactions WHERE wedding_id={$wid}");
        $this->query("DELETE FROM od_budget_items WHERE wedding_id={$wid}");
        $this->query("UPDATE od_accounts SET partner_one='',partner_two='',target_amount=0,wedding_date=NULL,city='' WHERE id={$wid}");
        $this->response(1, 'Data dibersihkan.');
    }
}

$api = new OurDayApi();
$method = $_GET['method'] ?? '';
$requestMethod = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'register':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->register();
        break;
    case 'login':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->login();
        break;
    case 'get_profile':
        if ($requestMethod !== 'GET') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus GET.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->get_profile();
        break;
    case 'save_profile':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->save_profile();
        break;
    case 'get_transactions':
        if ($requestMethod !== 'GET') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus GET.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->get_transactions();
        break;
    case 'save_transaction':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->save_transaction();
        break;
    case 'delete_transaction':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->delete_transaction();
        break;
    case 'get_budget_items':
        if ($requestMethod !== 'GET') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus GET.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->get_budget_items();
        break;
    case 'save_budget_item':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->save_budget_item();
        break;
    case 'delete_budget_item':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->delete_budget_item();
        break;
    case 'add_template_items':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->add_template_items();
        break;
    case 'clear_all':
        if ($requestMethod !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 0, 'message' => 'Method harus POST.', 'data' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $api->clear_all();
        break;
    default:
        http_response_code(404);
        echo json_encode(['status' => 0, 'message' => 'Method tidak ditemukan.', 'data' => null], JSON_UNESCAPED_UNICODE);
        break;
}
