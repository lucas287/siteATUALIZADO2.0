<?php
session_start();
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/conexao.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { $_SESSION['msg'] = 'Veículo inválido.'; header('Location: exibirVei.php'); exit; }

$stmt = $conn2->prepare('SELECT id, foto FROM veiculo WHERE id = :id LIMIT 1');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$veiculo = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$veiculo) { $_SESSION['msg'] = 'Veículo não encontrado.'; header('Location: exibirVei.php'); exit; }

if (empty($_SESSION['csrf_edit_image'])) $_SESSION['csrf_edit_image'] = bin2hex(random_bytes(32));
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_edit_image'], $token)) {
        http_response_code(403);
        $erro = 'Solicitação inválida. Atualize a página e tente novamente.';
    } else {
        $arquivo = $_FILES['foto'] ?? null;
        if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $erro = 'Selecione uma imagem para continuar.';
        } elseif (($arquivo['size'] ?? 0) > 5 * 1024 * 1024) {
            $erro = 'A imagem deve ter no máximo 5 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($arquivo['tmp_name']);
            $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($tipos[$mime]) || @getimagesize($arquivo['tmp_name']) === false) {
                $erro = 'Formato não permitido. Use JPG, PNG ou WEBP.';
            } else {
                $nomeNovo = bin2hex(random_bytes(16)) . '.' . $tipos[$mime];
                $pasta = __DIR__ . '/imagens/' . $id;
                if (!is_dir($pasta) && !mkdir($pasta, 0755, true)) {
                    $erro = 'Não foi possível preparar a pasta de imagens.';
                } elseif (!move_uploaded_file($arquivo['tmp_name'], $pasta . '/' . $nomeNovo)) {
                    $erro = 'Não foi possível salvar a imagem.';
                } else {
                    try {
                        $update = $conn2->prepare('UPDATE veiculo SET foto = :foto WHERE id = :id');
                        $update->bindValue(':foto', $nomeNovo, PDO::PARAM_STR);
                        $update->bindValue(':id', $id, PDO::PARAM_INT);
                        $update->execute();
                        $antiga = basename((string)($veiculo['foto'] ?? ''));
                        if ($antiga !== '' && $antiga !== $nomeNovo && is_file($pasta . '/' . $antiga)) @unlink($pasta . '/' . $antiga);
                        unset($_SESSION['csrf_edit_image']);
                        $_SESSION['msg'] = 'Foto atualizada com sucesso.';
                        header('Location: exibirVei.php'); exit;
                    } catch (Throwable $e) {
                        @unlink($pasta . '/' . $nomeNovo);
                        error_log('Erro ao atualizar foto do veículo: ' . $e->getMessage());
                        $erro = 'Não foi possível atualizar a foto.';
                    }
                }
            }
        }
    }
}
function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Editar foto | Voinich Motors</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:#0b0b0d;color:#f5f5f5;font-family:Segoe UI,Arial,sans-serif}.top{padding:18px 5%;background:#080808;border-bottom:1px solid #702026;display:flex;justify-content:space-between;gap:12px}.top a{color:#fff;text-decoration:none;font-weight:700}main{width:min(560px,92%);margin:45px auto;background:#17171c;border:1px solid #333;border-radius:14px;padding:28px}h1{margin-top:0}p{color:#aaa}input{width:100%;padding:12px;background:#0d0d0d;border:1px solid #444;border-radius:8px;color:white;margin:12px 0}button{padding:12px 18px;border:0;border-radius:8px;background:#df2028;color:white;font-weight:800;cursor:pointer}.error{color:#ff9292;background:#351317;padding:10px;border-radius:8px}
</style>
</head>
<body>
<header class="top"><a href="devs.php">VOINICH MOTORS</a><a href="exibirVei.php">Voltar aos veículos</a></header>
<main><h1>Editar foto do veículo #<?php echo (int)$id; ?></h1>
<p>Envie uma imagem JPG, PNG ou WEBP de até 5 MB.</p>
<?php if ($erro !== ''): ?><p class="error"><?php echo h($erro); ?></p><?php endif; ?>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['csrf_edit_image']); ?>">
<label for="foto">Nova imagem</label>
<input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" required>
<button type="submit">Salvar imagem</button>
</form></main>
</body>
</html>
