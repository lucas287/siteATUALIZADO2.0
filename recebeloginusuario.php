<?php
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), 'httponly' => true, 'samesite' => 'Lax']);
session_start();
require_once __DIR__ . '/conexao.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: loginusuario.php'); exit; }
$email = trim((string)($_POST['email'] ?? ''));
$senha = (string)($_POST['senha'] ?? '');
$stmt = $conn->prepare('SELECT id, senha FROM clientes WHERE email = ? LIMIT 1');
if (!$stmt) { error_log($conn->error); $_SESSION['msg'] = '<p style="color:red;">Não foi possível entrar agora.</p>'; header('Location: loginusuario.php'); exit; }
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$cliente = $result ? $result->fetch_assoc() : null;
$stmt->close();
$correta = false;
if ($cliente && $senha !== '') {
    $armazenada = (string)$cliente['senha'];
    if (password_verify($senha, $armazenada)) $correta = true;
    elseif (hash_equals($armazenada, $senha)) {
        $novoHash = password_hash($senha, PASSWORD_DEFAULT);
        $update = $conn->prepare('UPDATE clientes SET senha = ? WHERE id = ?');
        if ($update) { $id = (int)$cliente['id']; $update->bind_param('si', $novoHash, $id); $update->execute(); $update->close(); }
        $correta = true;
    }
}
if (!$cliente || !$correta) { $_SESSION['msg'] = '<p style="color:red;">E-mail ou senha incorretos.</p>'; header('Location: loginusuario.php'); exit; }
session_regenerate_id(true);
$_SESSION['cliente_id'] = (int)$cliente['id'];
header('Location: formcompra.php'); exit;
