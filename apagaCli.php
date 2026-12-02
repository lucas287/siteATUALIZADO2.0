<?php
session_start();
require_once __DIR__ . '/admin_auth.php';

include_once("conexao.php");
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_csrf_valid()) {
    header('Location: exibirClientes.php');
    exit;
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['msg'] = 'Selecione um cliente válido para excluir.';
    header('Location: exibirClientes.php');
    exit;
}
$stmt = $conn->prepare("DELETE FROM clientes WHERE id = ?");
if (!$stmt) {
    error_log('Prepare excluir cliente: '.$conn->error);
    $_SESSION['msg'] = 'Não foi possível preparar a exclusão.';
    header('Location: exibirClientes.php');
    exit;
}
$stmt->bind_param("i", $id);
if ($stmt->execute() && $stmt->affected_rows > 0) {
    $_SESSION['msg'] = 'Cliente excluído com sucesso.';
} else {
    $_SESSION['msg'] = 'Cliente não encontrado ou não foi possível excluir.';
}
header('Location: exibirClientes.php');
exit;
?>