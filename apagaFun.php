<?php
require_once __DIR__ . '/admin_auth.php';
 include_once("conexao.php");
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_csrf_valid()) { http_response_code(403); exit('Solicitação inválida.'); }
admin_require_master();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id === (int)$_SESSION['funcionario_id']) { $_SESSION['msg']='A Conta Mestre não pode ser excluída por este painel.'; header('Location: exibirFuncionario.php'); exit; }
$stmt=$conn->prepare("DELETE FROM funcionario WHERE id=? AND LOWER(email) <> LOWER(?)");
$emailMestre = ADMIN_MASTER_EMAIL;
$stmt->bind_param("is",$id,$emailMestre);
if ($stmt->execute() && $stmt->affected_rows > 0) { $_SESSION['msg']='Funcionário excluído com sucesso.'; }
else { $_SESSION['msg']='Não foi possível excluir. O funcionário pode não existir.'; }
header('Location: exibirFuncionario.php'); exit;
