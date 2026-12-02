<?php
session_start();
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/conexao.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_csrf_valid()) { header('Location: logvei.php'); exit; }
$campos = ['nome','preco','placa','km','ano','chassi','cor','tipo','renavam'];
foreach ($campos as $campo) $$campo = trim((string)($_POST[$campo] ?? ''));
if (in_array('', [$nome,$preco,$placa,$km,$ano,$chassi,$cor,$tipo,$renavam], true) || !preg_match('/^[A-Za-z0-9]{17}$/', $chassi) || !preg_match('/^\\d{11}$/', $renavam)) {
    $_SESSION['msg'] = 'Confira os dados do veículo e tente novamente.';
    header('Location: logvei.php'); exit;
}
try {
    $stmt = $conn2->prepare('INSERT INTO veiculo (nome, preco, placa, km, ano, chassi, cor, tipo, renavam) VALUES (:nome,:preco,:placa,:km,:ano,:chassi,:cor,:tipo,:renavam)');
    foreach ($campos as $campo) $stmt->bindValue(':' . $campo, $$campo, PDO::PARAM_STR);
    $stmt->execute();
    $_SESSION['msg'] = 'Veículo cadastrado com sucesso.';
} catch (Throwable $e) {
    error_log('Erro cadastro veículo: ' . $e->getMessage());
    $_SESSION['msg'] = 'Não foi possível cadastrar. Verifique placa, chassi e Renavam.';
}
header('Location: logvei.php'); exit;
