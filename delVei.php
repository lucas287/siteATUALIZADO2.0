<?php
session_start();
require_once __DIR__ . '/admin_auth.php';

include_once "conexao.php";
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_csrf_valid()) { header('Location: exibirVei.php'); exit; }
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) { $_SESSION['msg'] = 'Identificação do veículo inválida.'; header('Location: exibirVei.php'); exit; }
try {
    $find = $conn2->prepare('SELECT foto FROM veiculo WHERE id=:id LIMIT 1');
    $find->bindValue(':id', $id, PDO::PARAM_INT);
    $find->execute();
    $veiculo = $find->fetch(PDO::FETCH_ASSOC);
    if (!$veiculo) { $_SESSION['msg'] = 'Veículo não encontrado.'; header('Location: exibirVei.php'); exit; }
    $delete = $conn2->prepare('DELETE FROM veiculo WHERE id=:id LIMIT 1');
    $delete->bindValue(':id', $id, PDO::PARAM_INT);
    $delete->execute();
    if ($delete->rowCount() > 0) {
        $pasta = __DIR__ . '/imagens/' . $id;
        $foto = basename((string)($veiculo['foto'] ?? ''));
        if ($foto !== '' && is_file($pasta . '/' . $foto)) @unlink($pasta . '/' . $foto);
        if (is_dir($pasta)) {
            foreach (glob($pasta . '/*') ?: [] as $arquivo) if (is_file($arquivo)) @unlink($arquivo);
            @rmdir($pasta);
        }
        $_SESSION['msg'] = 'Veículo excluído com sucesso.';
    } else {
        $_SESSION['msg'] = 'Nenhum veículo foi excluído.';
    }
} catch (Throwable $e) {
    error_log('Erro ao excluir veículo: ' . $e->getMessage());
    $_SESSION['msg'] = 'Não foi possível excluir o veículo.';
}
header('Location: exibirVei.php');
exit;
?>