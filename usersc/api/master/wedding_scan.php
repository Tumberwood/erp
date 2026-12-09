<?php

require_once "method.php";

$api = new WeddingAPI();

$request_method = $_SERVER["REQUEST_METHOD"];
$method = $_GET["method"] ?? "";

switch ($method) {

    case 'login':
        if ($request_method !== 'POST') {
            http_response_code(405);
            exit;
        }

        $api->login();
        break;

    case 'get_wedding':
        if ($request_method !== 'GET') {
            http_response_code(405);
            exit;
        }

        $api->get_wedding();
        break;

    case 'get_guests':
        if ($request_method !== 'GET') {
            http_response_code(405);
            exit;
        }

        $api->get_guests();
        break;

    case 'checkin':
        if ($request_method !== 'POST') {
            http_response_code(405);
            exit;
        }

        $api->checkin();
        break;

    default:
        http_response_code(404);

        header('Content-Type: application/json');

        echo json_encode([
            'status' => 0,
            'message' => 'Method tidak ditemukan.',
            'data' => null
        ]);

        break;
}