<?php
// Inclua este arquivo antes de qualquer saída HTML em todas as rotas administrativas.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$agora = time();
$inatividadeMaxima = 1800; // 30 minutos
$ultimoAcesso = (int)($_SESSION['admin_ultimo_acesso'] ?? 0);
$idFuncionario = filter_var($_SESSION['funcionario_id'] ?? null, FILTER_VALIDATE_INT);

if (
    empty($_SESSION['admin_autenticado']) ||
    !$idFuncionario ||
    (!$ultimoAcesso || ($agora - $ultimoAcesso) > $inatividadeMaxima)
) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', $agora - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    $_SESSION['msg'] = 'Sua sessão expirou. Entre novamente para continuar.';
    header('Location: login_tela1.php');
    exit;
}

$_SESSION['admin_ultimo_acesso'] = $agora;

// Revoga imediatamente sessões de funcionários removidos do banco.
require_once __DIR__ . '/conexao.php';
$verifica = $conn->prepare('SELECT id, email FROM funcionario WHERE id = ? LIMIT 1');
if (!$verifica) {
    error_log('Não foi possível validar a conta administrativa: ' . $conn->error);
    http_response_code(503);
    exit('Não foi possível validar a sessão. Tente novamente.');
}
$verifica->bind_param('i', $idFuncionario);
$verifica->execute();
$verifica->bind_result($idVerificado, $emailVerificado);
$contaAtiva = $verifica->fetch();
$verifica->close();
if (!$contaAtiva) {
    $_SESSION = [];
    session_destroy();
    header('Location: login_tela1.php');
    exit;
}

// A conta mestre é identificada pelo e-mail confirmado no banco a cada requisição.
define('ADMIN_MASTER_EMAIL', 'lucasteste@gmail.com');
$_SESSION['funcionario_email'] = (string)$emailVerificado;
$_SESSION['admin_is_master'] = (strtolower(trim((string)$emailVerificado)) === ADMIN_MASTER_EMAIL);
if (!function_exists('admin_is_master')) {
    function admin_is_master(): bool {
        return !empty($_SESSION['admin_is_master']);
    }
}
if (!function_exists('admin_require_master')) {
    function admin_require_master(): void {
        if (!admin_is_master()) {
            http_response_code(403);
            exit('Ação permitida somente à Conta Mestre.');
        }
    }
}

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}
if (!function_exists('admin_csrf_valid')) {
    function admin_csrf_valid(): bool {
        $sent = (string)($_POST['csrf_token'] ?? '');
        $saved = (string)($_SESSION['admin_csrf_token'] ?? '');
        return $sent !== '' && $saved !== '' && hash_equals($saved, $sent);
    }
}
