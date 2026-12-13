<?php
// 接続情報は環境変数から読み込む（パスワードをコードに直接書かない）
$host   = getenv('DB_HOST') ?: 'db';
$dbname = getenv('DB_NAME');
$user   = getenv('DB_USER');
$pass   = getenv('DB_PASS');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // エラーの詳細は利用者に見せず、サーバーのログにだけ残す
    error_log('DB接続エラー: ' . $e->getMessage());
    http_response_code(500);
    exit('現在利用できません。時間をおいて再度お試しください。');
}
