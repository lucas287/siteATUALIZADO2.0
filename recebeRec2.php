<?php
// Recuperação de senha temporariamente bloqueada até a implantação de
// verificação por token enviado ao e-mail cadastrado.
session_start();
unset($_SESSION['id'], $_SESSION['password_reset_user'], $_SESSION['password_reset_verified']);
$_SESSION['msg'] = 'A recuperação automática de senha está temporariamente indisponível. Entre em contato com a equipe para validar sua identidade.';
header('Location: recuperaFun2.php');
exit;
