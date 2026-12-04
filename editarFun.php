<?php
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_csrf_valid()) { header('Location: exibirFuncionario.php'); exit; }
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nome = trim((string)($_POST['nome'] ?? ''));
$cpf = preg_replace('/\\D+/', '', (string)($_POST['cpf'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$senha = (string)($_POST['senha'] ?? '');

$alvo = $conn->prepare('SELECT email FROM funcionario WHERE id = ? LIMIT 1');
$alvo->bind_param('i', $id);
$alvo->execute();
$alvo->bind_result($emailAlvo);
$existeAlvo = $alvo->fetch();
$alvo->close();
if (!$existeAlvo) { $_SESSION['msg'] = 'Funcionário não encontrado.'; header('Location: exibirFuncionario.php'); exit; }
if (strtolower(trim((string)$emailAlvo)) === ADMIN_MASTER_EMAIL && !admin_is_master()) { http_response_code(403); exit('Somente a Conta Mestre pode editar seus próprios dados.'); }
if (strtolower(trim($email)) === ADMIN_MASTER_EMAIL && !admin_is_master()) { http_response_code(403); exit('Somente a Conta Mestre pode atribuir o e-mail mestre.'); }
if ($senha !== '') { admin_require_master(); }

if (!$id || $nome === '' || !preg_match('/^\\d{11}$/', $cpf) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['msg'] = 'Confira os dados informados e tente novamente.';
    header('Location: exibirFuncionario.php'); exit;
}
if ($senha !== '' && strlen($senha) < 8) {
    $_SESSION['msg'] = 'A nova senha precisa ter pelo menos 8 caracteres.';
    header('Location: editfun.php?id=' . $id); exit;
}

if ($senha !== '') {
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('UPDATE funcionario SET nome=?, cpf=?, email=?, senha=? WHERE id=?');
    if ($stmt) $stmt->bind_param('ssssi', $nome, $cpf, $email, $hash, $id);
} else {
    $stmt = $conn->prepare('UPDATE funcionario SET nome=?, cpf=?, email=? WHERE id=?');
    if ($stmt) $stmt->bind_param('sssi', $nome, $cpf, $email, $id);
}
if (!$stmt) {
    error_log('Prepare editar funcionário: ' . $conn->error);
    $_SESSION['msg'] = 'Não foi possível atualizar o funcionário.';
} elseif ($stmt->execute()) {
    $_SESSION['msg'] = 'Dados do funcionário atualizados.';
} else {
    error_log('Erro editar funcionário: ' . $stmt->error);
    $_SESSION['msg'] = 'Erro ao atualizar. Verifique se o CPF ou e-mail já está em uso.';
}
if (isset($stmt) && $stmt) $stmt->close();
header('Location: exibirFuncionario.php'); exit;
