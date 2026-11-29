<?php
// Protege todas as rotas administrativas. Inclua este arquivo antes de qualquer saída HTML.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['admin_autenticado']) || empty($_SESSION['funcionario_id'])) {
    $_SESSION['msg'] = 'Faça login como funcionário para acessar o painel administrativo.';
    header('Location: login_tela1.php');
    exit;
}
