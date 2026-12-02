<?php
session_start();
require_once __DIR__ . '/conexao.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: loguin.php'); exit; }
$campos = ['nome','cpf','cnh','rg','telefone','endereco','estado','email','genero','senha'];
foreach ($campos as $campo) $$campo = trim((string)($_POST[$campo] ?? ''));
$cpf = preg_replace('/\\D+/', '', $cpf);
$cnh = preg_replace('/\\D+/', '', $cnh);
$rg = preg_replace('/\\D+/', '', $rg);
$erros = [];
if ($nome === '') $erros[] = 'O nome é obrigatório.';
if (!preg_match('/^\\d{11}$/', $cpf)) $erros[] = 'CPF inválido.';
if (!preg_match('/^\\d{9}$/', $rg)) $erros[] = 'RG inválido.';
if (!preg_match('/^\\d{9}$/', $cnh)) $erros[] = 'CNH inválida.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Informe um e-mail válido.';
if (strlen($senha) < 8) $erros[] = 'A senha deve ter pelo menos 8 caracteres.';
if ($erros) { $_SESSION['msg'] = '<p style="color:red;">' . htmlspecialchars(implode(' ', $erros), ENT_QUOTES, 'UTF-8') . '</p>'; header('Location: loguin.php'); exit; }
$hash = password_hash($senha, PASSWORD_DEFAULT);
$stmt = $conn->prepare('INSERT INTO clientes (nome, cpf, cnh, rg, telefone, endereco, estado, email, genero, senha) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
if (!$stmt) { error_log($conn->error); $_SESSION['msg'] = 'Não foi possível cadastrar.'; header('Location: loguin.php'); exit; }
$stmt->bind_param('ssssssssss', $nome, $cpf, $cnh, $rg, $telefone, $endereco, $estado, $email, $genero, $hash);
if ($stmt->execute()) { $_SESSION['msg'] = '<p style="color:green;">Usuário cadastrado com sucesso.</p>'; header('Location: loginusuario.php'); }
else { error_log($stmt->error); $_SESSION['msg'] = '<p style="color:red;">Não foi possível cadastrar. Verifique se CPF ou e-mail já estão em uso.</p>'; header('Location: loguin.php'); }
$stmt->close(); exit;
