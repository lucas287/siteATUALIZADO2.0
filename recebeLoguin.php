<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/conexao.php';

// Este fluxo apenas autentica. Não altera senhas nem a estrutura do banco.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: login_tela1.php'); exit; }
$email = trim((string)($_POST['email'] ?? ''));
$senha = (string)($_POST['senha'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
    $_SESSION['msg'] = '<p style="color:red;">Informe e-mail e senha válidos.</p>';
    header('Location: login_tela1.php'); exit;
}

$stmt = $conn->prepare('SELECT id, email, senha FROM funcionario WHERE email = ? LIMIT 1');
if (!$stmt) {
    error_log($conn->error);
    $_SESSION['msg'] = '<p style="color:red;">Erro ao entrar. Tente novamente.</p>';
    header('Location: login_tela1.php'); exit;
}
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($funcionarioId, $funcionarioEmail, $funcionarioSenha);
$funcionario = $stmt->fetch()
    ? ['id' => $funcionarioId, 'email' => $funcionarioEmail, 'senha' => $funcionarioSenha]
    : null;
$stmt->close();

$correta = false;
if ($funcionario) {
    $armazenada = (string)$funcionario['senha'];
    // Aceita hashes compatíveis com password_hash e senhas antigas em texto puro,
    // sem regravar, redefinir ou modificar qualquer senha durante o login.
    $correta = password_verify($senha, $armazenada) || hash_equals($armazenada, $senha);
}

if (!$funcionario || !$correta) {
    $_SESSION['msg'] = '<p style="color:red;">E-mail ou senha incorretos.</p>';
    header('Location: login_tela1.php'); exit;
}

session_regenerate_id(true);
$_SESSION = [];
$_SESSION['admin_autenticado'] = true;
$_SESSION['funcionario_id'] = (int)$funcionario['id'];
$_SESSION['funcionario_email'] = (string)$funcionario['email'];
$_SESSION['admin_ultimo_acesso'] = time();
header('Location: devs.php'); exit;
