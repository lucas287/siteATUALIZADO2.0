<?php
session_start();
require_once __DIR__ . '/conexao.php';

$campos = ['nome','cpf','cnh','rg','telefone','endereco','estado','email','genero','senha'];
foreach ($campos as $campo) {
    $$campo = trim((string)($_POST[$campo] ?? ''));
}
$erros = [];
if ($nome === '') $erros[] = 'O nome é obrigatório.';
if (!preg_match('/^\d{11}$/', $cpf)) $erros[] = 'CPF inválido. Deve conter 11 dígitos.';
if (!preg_match('/^\d{9}$/', $rg)) $erros[] = 'RG inválido. Deve conter 9 dígitos.';
if (!preg_match('/^\d{9}$/', $cnh)) $erros[] = 'CNH inválida. Deve conter 9 dígitos.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Informe um e-mail válido.';
if (strlen($senha) < 6) $erros[] = 'A senha deve ter pelo menos 6 caracteres.';
if ($erros) {
    $_SESSION['msg'] = '<p style="color:red;">' . implode('<br>', $erros) . '</p>';
    header('Location: loguin.php'); exit;
}
$senhaHash = password_hash($senha, PASSWORD_DEFAULT);
$stmt = $conn->prepare('INSERT INTO clientes (nome, cpf, cnh, rg, telefone, endereco, estado, email, genero, senha) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
if (!$stmt) {
    error_log('Erro ao preparar cadastro de cliente: ' . $conn->error);
    $_SESSION['msg'] = '<p style="color:red;">Não foi possível realizar o cadastro. Tente novamente.</p>';
    header('Location: loguin.php'); exit;
}
$stmt->bind_param('ssssssssss', $nome, $cpf, $cnh, $rg, $telefone, $endereco, $estado, $email, $genero, $senhaHash);
if ($stmt->execute()) {
    $_SESSION['msg'] = '<p style="color:green;">Usuário cadastrado com sucesso.</p>';
    $destino = 'loginusuario.php';
} else {
    error_log('Erro no cadastro de cliente: ' . $stmt->error);
    $_SESSION['msg'] = '<p style="color:red;">Não foi possível cadastrar. Verifique se o e-mail ou CPF já estão em uso.</p>';
    $destino = 'loguin.php';
}
$stmt->close();
header('Location: ' . $destino); exit;
