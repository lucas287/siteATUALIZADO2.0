<?php
// Bloqueia POST direto com ID arbitrário: não há autorização de redefinição válida.
session_start();
unset($_SESSION['id'], $_SESSION['password_reset_user'], $_SESSION['password_reset_verified']);
$_SESSION['msg'] = 'A redefinição de senha está temporariamente indisponível. Entre em contato com a equipe.';
header('Location: recuperaFun2.php');
exit;
