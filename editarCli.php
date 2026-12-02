<?php
session_start();
require_once __DIR__ . '/admin_auth.php';

include_once("conexao.php");
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_csrf_valid()) { header('Location: exibirClientes.php'); exit; }
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nome = trim($_POST['nome'] ?? '');
$cpf = preg_replace('/\D+/', '', $_POST['cpf'] ?? '');
$cnh = preg_replace('/\D+/', '', $_POST['cnh'] ?? '');
$rg = preg_replace('/\D+/', '', $_POST['rg'] ?? '');
$telefone = trim($_POST['telefone'] ?? '');
$endereco = trim($_POST['endereco'] ?? '');
$estado = strtoupper(trim($_POST['estado'] ?? ''));
$email = trim($_POST['email'] ?? '');
$genero = trim($_POST['genero'] ?? '');
$erros = [];
if (!$id) $erros[] = 'Identificação do cliente inválida.';
if ($nome === '') $erros[] = 'O nome é obrigatório.';
if (!preg_match('/^\d{11}$/', $cpf)) $erros[] = 'CPF deve conter 11 números.';
if (!preg_match('/^\d{9}$/', $cnh)) $erros[] = 'CNH deve conter 9 números.';
if (!preg_match('/^\d{9}$/', $rg)) $erros[] = 'RG deve conter 9 números.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Informe um e-mail válido.';
if (!in_array($genero, ['masculino','feminino','outro'], true)) $erros[] = 'Selecione um gênero válido.';
$estados = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
if ($estado !== '' && !in_array($estado, $estados, true)) $erros[] = 'Estado inválido.';
if ($erros) {
    $_SESSION['msg'] = implode(' ', $erros);
    header('Location: editCli.php?id=' . (int)$id);
    exit;
}
$stmt = $conn->prepare("UPDATE clientes SET nome=?, cpf=?, cnh=?, rg=?, telefone=?, endereco=?, estado=?, email=?, genero=? WHERE id=?");
if (!$stmt) { error_log('Prepare editar cliente: '.$conn->error); $_SESSION['msg']='Não foi possível preparar a atualização.'; header('Location: editCli.php?id='.(int)$id); exit; }
$stmt->bind_param("sssssssssi", $nome, $cpf, $cnh, $rg, $telefone, $endereco, $estado, $email, $genero, $id);
if ($stmt->execute()) {
    $_SESSION['msg'] = 'Cadastro do cliente atualizado com sucesso.';
    header('Location: exibirClientes.php');
    exit;
}
error_log('Erro editar cliente: '.$stmt->error);
$_SESSION['msg'] = 'Não foi possível atualizar. Verifique se CPF, CNH ou e-mail já estão cadastrados.';
header('Location: editCli.php?id=' . (int)$id);
exit;
?>