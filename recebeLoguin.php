<?php
session_start();
require_once __DIR__ . '/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login_tela1.php');
    exit;
}
$email = trim((string)($_POST['email'] ?? ''));
$senha = (string)($_POST['senha'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
    $_SESSION['msg'] = '<p style="color:red;">Informe um e-mail e uma senha válidos.</p>';
    header('Location: login_tela1.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, email, senha FROM funcionario WHERE email = ? LIMIT 1');
if (!$stmt) {
    error_log('Falha ao preparar login administrativo: ' . $conn->error);
    $_SESSION['msg'] = '<p style="color:red;">Não foi possível entrar agora. Tente novamente.</p>';
    header('Location: login_tela1.php');
    exit;
}
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$funcionario = $result ? $result->fetch_assoc() : null;
$stmt->close();

$senhaCorreta = false;
if ($funcionario) {
    $armazenada = (string)$funcionario['senha'];
    // Compatibilidade temporária com contas antigas em texto simples.
    $senhaCorreta = password_verify($senha, $armazenada) || hash_equals($armazenada, $senha);
}

if (!$funcionario || !$senhaCorreta) {
    $_SESSION['msg'] = '<p style="color:red;">E-mail ou senha incorretos.</p>';
    header('Location: login_tela1.php');
    exit;
}

session_regenerate_id(true);
$_SESSION['admin_autenticado'] = true;
$_SESSION['funcionario_id'] = (int)$funcionario['id'];
$_SESSION['funcionario_email'] = (string)$funcionario['email'];
unset($_SESSION['msg']);
header('Location: devs.php');
exit;
