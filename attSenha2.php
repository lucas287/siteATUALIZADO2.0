<?php
session_start();
require_once __DIR__ . '/conexao.php';
$id = (int)($_POST['id'] ?? 0);
$senha = (string)($_POST['senha'] ?? '');
$confirmacao = (string)($_POST['rsenha'] ?? '');
if ($id <= 0 || strlen($senha) < 6 || $senha !== $confirmacao) {
    $_SESSION['msg'] = '<p style="color:red;">As senhas devem coincidir e ter pelo menos 6 caracteres.</p>';
    header('Location: recuperaFun2.php'); exit;
}
$hash = password_hash($senha, PASSWORD_DEFAULT);
$stmt = $conn->prepare('UPDATE clientes SET senha = ? WHERE id = ?');
$stmt->bind_param('si', $hash, $id);
if ($stmt->execute()) {
    $_SESSION['msg'] = '<p style="color:green;">Senha atualizada. Faça login novamente.</p>';
    $destino = 'login_tela2.php';
} else {
    $_SESSION['msg'] = '<p style="color:red;">Não foi possível atualizar a senha.</p>';
    $destino = 'recuperaFun2.php';
}
$stmt->close();
unset($_SESSION['id']);
header('Location: ' . $destino); exit;
