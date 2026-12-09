
<?php

// =====================================================
// CORS CONFIGURATION
// =====================================================

// Izinkan request dari semua origin (Flutter Web / browser).
// Tidak menggunakan cookie credentials; autentikasi memakai Bearer token.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

// Browser mengirim OPTIONS sebelum request POST tertentu.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

include("../../../users/init.php");
include("../../../usersc/lib/DataTables.php");
include("../../../usersc/helpers/datatables_fn_debug.php");
require "../../../usersc/vendor/autoload.php";

header('Content-Type: application/json; charset=utf-8');

// =====================================================
// CONFIGURATION
// =====================================================

define('WEDDING_API_SECRET', 'GANTI_DENGAN_SECRET_RANDOM_YANG_PANJANG');
define('WEDDING_TOKEN_EXPIRE', 604800); // 7 hari


class WeddingAPI
{
    // =====================================================
    // DATABASE
    // Mengikuti pola DataTables:
    // $db->raw()->exec($sql);
    // $result = $query->fetchAll();
    // =====================================================

    private function query($sql)
    {
        global $db;

        return $db->raw()->exec($sql);
    }

    private function rows($sql)
    {
        $query = $this->query($sql);

        return $query->fetchAll();
    }

    // Escape nilai string untuk SQL.
    private function sqlString($value)
    {
        return "'" . str_replace("'", "''", (string) $value) . "'";
    }

    // =====================================================
    // RESPONSE
    // =====================================================

    private function response($status, $message, $data = null, $httpCode = 200)
    {
        http_response_code($httpCode);

        echo json_encode([
            'status'  => $status,
            'message' => $message,
            'data'    => $data
        ]);

        exit;
    }

    // =====================================================
    // INPUT JSON / POST
    // =====================================================

    private function input()
    {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);

        if (is_array($json)) {
            return $json;
        }

        return $_POST;
    }

    // =====================================================
    // HEADER
    // =====================================================

    private function headers()
    {
        if (function_exists('getallheaders')) {
            return getallheaders();
        }

        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $name = str_replace(
                    ' ',
                    '-',
                    ucwords(strtolower(str_replace('_', ' ', substr($key, 5))))
                );

                $headers[$name] = $value;
            }
        }

        return $headers;
    }

    // =====================================================
    // CREATE TOKEN
    // =====================================================

    private function createToken($weddingId)
    {
        $payload = [
            'id_wedding_scan_h' => (int) $weddingId,
            'exp' => time() + WEDDING_TOKEN_EXPIRE
        ];

        $encoded = rtrim(
            strtr(
                base64_encode(json_encode($payload)),
                '+/',
                '-_'
            ),
            '='
        );

        $signature = hash_hmac(
            'sha256',
            $encoded,
            WEDDING_API_SECRET
        );

        return $encoded . '.' . $signature;
    }

    // =====================================================
    // AUTHENTICATE TOKEN
    // =====================================================

    private function authenticate()
    {
        $headers = $this->headers();

        $authorization = null;

        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $authorization = $value;
                break;
            }
        }

        if (!$authorization) {
            $this->response(
                0,
                'Authorization token tidak ditemukan.',
                null,
                401
            );
        }

        if (!preg_match('/Bearer\s+(.+)/i', $authorization, $matches)) {
            $this->response(
                0,
                'Format token tidak valid.',
                null,
                401
            );
        }

        $token = trim($matches[1]);
        $parts = explode('.', $token);

        if (count($parts) !== 2) {
            $this->response(
                0,
                'Token tidak valid.',
                null,
                401
            );
        }

        $encoded = $parts[0];
        $signature = $parts[1];

        $expectedSignature = hash_hmac(
            'sha256',
            $encoded,
            WEDDING_API_SECRET
        );

        if (!hash_equals($expectedSignature, $signature)) {
            $this->response(
                0,
                'Signature token tidak valid.',
                null,
                401
            );
        }

        $payloadEncoded = strtr($encoded, '-_', '+/');

        $padding = strlen($payloadEncoded) % 4;

        if ($padding > 0) {
            $payloadEncoded .= str_repeat('=', 4 - $padding);
        }

        $payload = json_decode(
            base64_decode($payloadEncoded),
            true
        );

        if (
            !is_array($payload) ||
            empty($payload['id_wedding_scan_h']) ||
            empty($payload['exp'])
        ) {
            $this->response(
                0,
                'Payload token tidak valid.',
                null,
                401
            );
        }

        if ($payload['exp'] < time()) {
            $this->response(
                0,
                'Token sudah kedaluwarsa. Silakan login kembali.',
                null,
                401
            );
        }

        return (int) $payload['id_wedding_scan_h'];
    }

    // =====================================================
    // LOGIN
    // POST ?method=login
    // =====================================================

    public function login()
	{
		$input = $this->input();

		$username = trim($input['username'] ?? '');
		$password = (string) ($input['password'] ?? '');

		if ($username === '' || $password === '') {
			$this->response(
				0,
				'Username dan password wajib diisi.',
				null,
				400
			);
		}

		$usernameSQL = $this->sqlString($username);

		$result = $this->rows("
			SELECT
				id,
				kode,
				nama,
				nama_pria,
				nama_wanita,
				acara,
				tempat,
				tanggal,
				jam,
				email,
				password,
				keterangan
			FROM wedding_scan_h
			WHERE email = {$usernameSQL}
			LIMIT 1
		");

		$wedding = $result[0] ?? null;

		if (!$wedding) {
			$this->response(
				0,
				'Username atau password salah.',
				null,
				401
			);
		}

		$storedPassword = (string) ($wedding['password'] ?? '');

		// Validasi password langsung tanpa hashing.
		if (!hash_equals($storedPassword, $password)) {
			$this->response(
				0,
				'Username atau password salah.',
				null,
				401
			);
		}

		// Buat token login.
		$token = $this->createToken($wedding['id']);

		// Jangan tampilkan password dalam response.
		unset($wedding['password']);

		$this->response(
			1,
			'Login berhasil.',
			[
				'token' => $token,
				'wedding' => $wedding
			]
		);
	}

    // =====================================================
    // GET WEDDING PROFILE
    // GET ?method=get_wedding
    // =====================================================

    public function get_wedding()
    {
        $weddingId = $this->authenticate();

        $result = $this->rows("
            SELECT
                id,
                kode,
                nama,
                nama_pria,
                nama_wanita,
                acara,
                tempat,
                tanggal,
                jam,
                email,
                keterangan
            FROM wedding_scan_h
            WHERE id = {$weddingId}
            LIMIT 1
        ");

        $data = $result[0] ?? null;

        if (!$data) {
            $this->response(
                0,
                'Data wedding tidak ditemukan.',
                null,
                404
            );
        }

        $this->response(
            1,
            'Data wedding berhasil diambil.',
            $data
        );
    }

    // =====================================================
    // GET GUEST LIST
    // GET ?method=get_guests
    // =====================================================

    public function get_guests()
    {
        $weddingId = $this->authenticate();

        $result = $this->rows("
            SELECT
                d.id,
                d.id_wedding_scan_h,
                d.nama,
                d.keterangan,
                d.tanggaljam_datang,
                CASE
                    WHEN d.tanggaljam_datang IS NULL THEN 0
                    ELSE 1
                END AS is_checkin
            FROM wedding_scan_d d
            WHERE d.id_wedding_scan_h = {$weddingId}
            ORDER BY d.nama ASC
        ");

        $this->response(
            1,
            'Daftar tamu berhasil diambil.',
            $result
        );
    }

    // =====================================================
    // CHECK-IN GUEST
    // POST ?method=checkin
    //
    // BODY:
    // {
    //     "id": 1
    // }
    // =====================================================

    public function checkin()
    {
        $weddingId = $this->authenticate();

        $input = $this->input();

        $guestId = (int) ($input['id'] ?? 0);

        if ($guestId <= 0) {
            $this->response(
                0,
                'ID tamu wajib diisi.',
                null,
                400
            );
        }

        // Pastikan tamu milik wedding yang sedang login.
        $result = $this->rows("
            SELECT
                id,
                id_wedding_scan_h,
                nama,
                keterangan,
                tanggaljam_datang
            FROM wedding_scan_d
            WHERE id = {$guestId}
              AND id_wedding_scan_h = {$weddingId}
            LIMIT 1
        ");

        $guest = $result[0] ?? null;

        if (!$guest) {
            $this->response(
                0,
                'Tamu tidak ditemukan pada acara ini.',
                null,
                404
            );
        }

        // Cegah check-in ganda.
        if (!empty($guest['tanggaljam_datang'])) {
            $this->response(
                1,
                'Tamu sudah melakukan check-in.',
                [
                    'id' => (int) $guest['id'],
                    'nama' => $guest['nama'],
                    'tanggaljam_datang' => $guest['tanggaljam_datang'],
                    'already_checkin' => true
                ]
            );
        }

        // Update check-in.
        $this->query("
            UPDATE wedding_scan_d
            SET tanggaljam_datang = NOW()
            WHERE id = {$guestId}
              AND id_wedding_scan_h = {$weddingId}
              AND tanggaljam_datang IS NULL
        ");

        // Ambil data terbaru setelah update.
        $result = $this->rows("
            SELECT
                id,
                nama,
                tanggaljam_datang
            FROM wedding_scan_d
            WHERE id = {$guestId}
              AND id_wedding_scan_h = {$weddingId}
            LIMIT 1
        ");

        $checkedIn = $result[0] ?? null;

        if (!$checkedIn || empty($checkedIn['tanggaljam_datang'])) {
            $this->response(
                0,
                'Check-in gagal.',
                null,
                409
            );
        }

        $this->response(
            1,
            'Check-in berhasil.',
            [
                'id' => (int) $checkedIn['id'],
                'nama' => $checkedIn['nama'],
                'tanggaljam_datang' => $checkedIn['tanggaljam_datang'],
                'already_checkin' => false
            ]
        );
    }

    // =====================================================
    // ADD GUEST
    // POST ?method=add_guest
    // BODY: {"nama":"Nama Tamu","keterangan":"Opsional"}
    // =====================================================

    public function add_guest()
    {
        $weddingId = $this->authenticate();
        $input = $this->input();

        $nama = trim($input['nama'] ?? '');
        $keterangan = trim($input['keterangan'] ?? '');

        if ($nama === '') {
            $this->response(
                0,
                'Nama tamu wajib diisi.',
                null,
                400
            );
        }

        $namaSQL = $this->sqlString($nama);
        $keteranganSQL = $this->sqlString($keterangan);

        // ID tamu dibuat otomatis oleh AUTO_INCREMENT.
        $this->query("
            INSERT INTO wedding_scan_d (
                id_wedding_scan_h,
                nama,
                keterangan,
                tanggaljam_datang
            ) VALUES (
                {$weddingId},
                {$namaSQL},
                {$keteranganSQL},
                NULL
            )
        ");

        $inserted = $this->rows("
            SELECT
                id,
                id_wedding_scan_h,
                nama,
                keterangan,
                tanggaljam_datang,
                CASE
                    WHEN tanggaljam_datang IS NULL THEN 0
                    ELSE 1
                END AS is_checkin
            FROM wedding_scan_d
            WHERE id = LAST_INSERT_ID()
              AND id_wedding_scan_h = {$weddingId}
            LIMIT 1
        ");

        // Fallback jika nama kolom ID pada tabel berbeda dari asumsi.
        if (empty($inserted)) {
            $inserted = $this->rows("
                SELECT
                    id,
                    id_wedding_scan_h,
                    nama,
                    keterangan,
                    tanggaljam_datang,
                    CASE
                        WHEN tanggaljam_datang IS NULL THEN 0
                        ELSE 1
                    END AS is_checkin
                FROM wedding_scan_d
                WHERE id_wedding_scan_h = {$weddingId}
                  AND nama = {$namaSQL}
                  AND keterangan = {$keteranganSQL}
                  AND tanggaljam_datang IS NULL
                ORDER BY id DESC
                LIMIT 1
            ");
        }

        $guest = $inserted[0] ?? null;

        if (!$guest) {
            $this->response(
                0,
                'Tamu tersimpan, tetapi data hasil insert gagal dibaca.',
                null,
                500
            );
        }

        $guest['id'] = (int) $guest['id'];
        $guest['id_wedding_scan_h'] = (int) $guest['id_wedding_scan_h'];
        $guest['is_checkin'] = (int) $guest['is_checkin'];

        $this->response(
            1,
            'Tamu berhasil ditambahkan.',
            $guest
        );
    }
}


// =====================================================
// ROUTER
// =====================================================

$api = new WeddingAPI();

$method = $_GET['method'] ?? '';

$requestMethod = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'login':

        if ($requestMethod !== 'POST') {
            http_response_code(405);

            echo json_encode([
                'status' => 0,
                'message' => 'Method harus POST.',
                'data' => null
            ]);

            exit;
        }

        $api->login();
        break;


    case 'get_wedding':

        if ($requestMethod !== 'GET') {
            http_response_code(405);

            echo json_encode([
                'status' => 0,
                'message' => 'Method harus GET.',
                'data' => null
            ]);

            exit;
        }

        $api->get_wedding();
        break;


    case 'get_guests':

        if ($requestMethod !== 'GET') {
            http_response_code(405);

            echo json_encode([
                'status' => 0,
                'message' => 'Method harus GET.',
                'data' => null
            ]);

            exit;
        }

        $api->get_guests();
        break;


    case 'checkin':

        if ($requestMethod !== 'POST') {
            http_response_code(405);

            echo json_encode([
                'status' => 0,
                'message' => 'Method harus POST.',
                'data' => null
            ]);

            exit;
        }

        $api->checkin();
        break;


    case 'add_guest':

        if ($requestMethod !== 'POST') {
            http_response_code(405);

            echo json_encode([
                'status' => 0,
                'message' => 'Method harus POST.',
                'data' => null
            ]);

            exit;
        }

        $api->add_guest();
        break;


    default:

        http_response_code(404);

        echo json_encode([
            'status' => 0,
            'message' => 'Method tidak ditemukan.',
            'data' => null
        ]);

        break;
}
