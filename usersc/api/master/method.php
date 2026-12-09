
<?php

include("../../../users/init.php");
include("../../../usersc/lib/DataTables.php");
include("../../../usersc/helpers/datatables_fn_debug.php");
require "../../../usersc/vendor/autoload.php";

header('Content-Type: application/json; charset=utf-8');

// =====================================================
// CONFIGURATION
// =====================================================

// Ganti dengan secret random yang panjang.
// Gunakan secret yang sama selama token masih digunakan.
define('WEDDING_API_SECRET', 'GANTI_DENGAN_SECRET_RANDOM_YANG_PANJANG');

define('WEDDING_TOKEN_EXPIRE', 604800); // 7 hari


class WeddingAPI
{
    // =====================================================
    // DATABASE
    // =====================================================

    private function db()
    {
        global $db;

        // Menggunakan koneksi PDO dari UserSpice.
        return $db->raw();
    }


    // =====================================================
    // RESPONSE JSON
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
    // VALIDATE TOKEN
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
        $password = $input['password'] ?? '';

        if ($username === '' || $password === '') {
            $this->response(
                0,
                'Username dan password wajib diisi.',
                null,
                400
            );
        }

        // Username menggunakan email generated column.
        $stmt = $this->db()->prepare("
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
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$username]);

        $wedding = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$wedding) {
            $this->response(
                0,
                'Username atau password salah.',
                null,
                401
            );
        }

        $storedPassword = (string) ($wedding['password'] ?? '');

        if ($storedPassword === '') {
            $this->response(
                0,
                'Password akun belum diatur.',
                null,
                401
            );
        }

        // Mendukung password_hash dan password lama plaintext.
        $passwordInfo = password_get_info($storedPassword);

        $isHashed = !empty($passwordInfo['algo']);

        if ($isHashed) {
            $passwordValid = password_verify(
                $password,
                $storedPassword
            );
        } else {
            $passwordValid = hash_equals(
                $storedPassword,
                (string) $password
            );
        }

        if (!$passwordValid) {
            $this->response(
                0,
                'Username atau password salah.',
                null,
                401
            );
        }

        // Upgrade password plaintext menjadi password hash.
        if (!$isHashed) {
            $newPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $update = $this->db()->prepare("
                UPDATE wedding_scan_h
                SET password = ?
                WHERE id = ?
            ");

            $update->execute([
                $newPassword,
                $wedding['id']
            ]);
        }

        $token = $this->createToken($wedding['id']);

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

        $stmt = $this->db()->prepare("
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
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$weddingId]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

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

        $stmt = $this->db()->prepare("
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
            WHERE d.id_wedding_scan_h = ?
            ORDER BY d.nama ASC
        ");

        $stmt->execute([$weddingId]);

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->response(
            1,
            'Daftar tamu berhasil diambil.',
            $data
        );
    }


    // =====================================================
    // CHECK-IN GUEST
    // POST ?method=checkin
    //
    // JSON:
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

        // Pastikan tamu merupakan milik wedding yang login.
        $stmt = $this->db()->prepare("
            SELECT
                id,
                id_wedding_scan_h,
                nama,
                keterangan,
                tanggaljam_datang
            FROM wedding_scan_d
            WHERE id = ?
              AND id_wedding_scan_h = ?
            LIMIT 1
        ");

        $stmt->execute([
            $guestId,
            $weddingId
        ]);

        $guest = $stmt->fetch(PDO::FETCH_ASSOC);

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

        // Update check-in secara atomik.
        $update = $this->db()->prepare("
            UPDATE wedding_scan_d
            SET tanggaljam_datang = NOW()
            WHERE id = ?
              AND id_wedding_scan_h = ?
              AND tanggaljam_datang IS NULL
        ");

        $update->execute([
            $guestId,
            $weddingId
        ]);

        if ($update->rowCount() === 0) {
            // Periksa ulang untuk mengantisipasi scan bersamaan.
            $check = $this->db()->prepare("
                SELECT
                    id,
                    nama,
                    tanggaljam_datang
                FROM wedding_scan_d
                WHERE id = ?
                  AND id_wedding_scan_h = ?
                LIMIT 1
            ");

            $check->execute([
                $guestId,
                $weddingId
            ]);

            $latest = $check->fetch(PDO::FETCH_ASSOC);

            if ($latest && !empty($latest['tanggaljam_datang'])) {
                $this->response(
                    1,
                    'Tamu sudah melakukan check-in.',
                    [
                        'id' => (int) $latest['id'],
                        'nama' => $latest['nama'],
                        'tanggaljam_datang' => $latest['tanggaljam_datang'],
                        'already_checkin' => true
                    ]
                );
            }

            $this->response(
                0,
                'Check-in gagal.',
                null,
                409
            );
        }

        // Ambil waktu check-in aktual dari database.
        $result = $this->db()->prepare("
            SELECT
                id,
                nama,
                tanggaljam_datang
            FROM wedding_scan_d
            WHERE id = ?
              AND id_wedding_scan_h = ?
            LIMIT 1
        ");

        $result->execute([
            $guestId,
            $weddingId
        ]);

        $checkedIn = $result->fetch(PDO::FETCH_ASSOC);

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
}


// =====================================================
// ROUTER
// =====================================================

$api = new WeddingAPI();

$method = $_GET['method'] ?? '';

switch ($method) {

    case 'login':
        $api->login();
        break;

    case 'get_wedding':
        $api->get_wedding();
        break;

    case 'get_guests':
        $api->get_guests();
        break;

    case 'checkin':
        $api->checkin();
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
