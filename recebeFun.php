<?php
session_start();
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_csrf_valid()) { http_response_code(403); exit('Solicitação inválida.'); }
$nome = trim((string)($_POST['nome'] ?? ''));
$cpf = trim((string)($_POST['cpf'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$senha = (string)($_POST['senha'] ?? '');
$repetirSenha = (string)($_POST['repetirSenha'] ?? '');

$erros = [];
if ($nome === '') $erros[] = 'O nome é obrigatório.';
if (!preg_match('/^\d{11}$/', $cpf)) $erros[] = 'CPF inválido. Deve conter 11 dígitos.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Informe um e-mail válido.';
if (strtolower($email) === ADMIN_MASTER_EMAIL && !admin_is_master()) { http_response_code(403); exit('Somente a Conta Mestre pode cadastrar esse e-mail.'); }
if (strlen($senha) < 8) $erros[] = 'A senha deve ter pelo menos 8 caracteres.';
if ($senha !== $repetirSenha) $erros[] = 'As senhas não coincidem.';
if ($erros) {
    $_SESSION['msg'] = '<p style="color:red;">' . implode('<br>', $erros) . '</p>';
    header('Location: logfun.php'); exit;
}
$senhaHash = password_hash($senha, PASSWORD_DEFAULT);
$stmt = $conn->prepare('INSERT INTO funcionario (nome, cpf, email, senha) VALUES (?, ?, ?, ?)');
if (!$stmt) {
    error_log('Erro ao preparar cadastro de funcionário: ' . $conn->error);
    $_SESSION['msg'] = '<p style="color:red;">Não foi possível cadastrar o funcionário.</p>';
    header('Location: logfun.php'); exit;
}
$stmt->bind_param('ssss', $nome, $cpf, $email, $senhaHash);
if ($stmt->execute()) {
    $_SESSION['msg'] = '<p style="color:green;">Funcionário cadastrado com sucesso.</p>';
} else {
    error_log('Erro no cadastro de funcionário: ' . $stmt->error);
    $_SESSION['msg'] = '<p style="color:red;">Não foi possível cadastrar. Verifique se os dados já estão em uso.</p>';
}
$stmt->close();
header('Location: logfun.php'); exit;
