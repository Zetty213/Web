<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$body = trim($_POST['body'] ?? '');
if ($body === '') {
    exit('本文を入力してください');
}
if (mb_strlen($body) > 2000) {
    exit('本文は2000文字以内にしてください');
}

$imagePath = null;

if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        exit('画像のアップロードに失敗しました');
    }
    if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
        exit('画像は5MB以下にしてください');
    }

    // ファイル名の拡張子は偽装できるため信用せず、中身から画像の種類を判定する
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($_FILES['image']['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($_FILES['image']['tmp_name']) === false) {
        exit('アップロードできるのは JPEG / PNG / GIF / WebP の画像だけです');
    }

    // 保存名はランダムに作り、拡張子も判定結果から決める
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $filename)) {
        exit('画像の保存に失敗しました');
    }
    $imagePath = 'uploads/' . $filename;
}

$stmt = $pdo->prepare('INSERT INTO posts (body, image_path) VALUES (?, ?)');
$stmt->execute([$body, $imagePath]);

header('Location: index.php');
exit;
