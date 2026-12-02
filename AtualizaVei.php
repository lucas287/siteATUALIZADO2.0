<?php
session_start();
require_once __DIR__ . '/admin_auth.php';

include_once "conexao.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_valid()) { http_response_code(403); exit('Solicitação inválida. Atualize a página e tente novamente.'); }
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $campos = ['nome','preco','placa','km','ano','chassi','cor','tipo','renavam'];
    $dados = [];
    foreach ($campos as $campo) $dados[$campo] = trim((string)($_POST[$campo] ?? ''));
    $erros = [];
    if (!$id) $erros[] = 'Identificação do veículo inválida.';
    foreach ($campos as $campo) if ($dados[$campo] === '') $erros[] = 'Preencha todos os campos obrigatórios.';
    if ($erros) {
        $_SESSION['msg'] = implode(' ', array_unique($erros));
        header('Location: AtualizaVei.php?id=' . (int)$id); exit;
    }
    try {
        $sql = "UPDATE veiculo SET nome=:nome, preco=:preco, placa=:placa, km=:km, ano=:ano, chassi=:chassi, cor=:cor, tipo=:tipo, renavam=:renavam WHERE id=:id";
        $stmt = $conn2->prepare($sql);
        foreach ($dados as $campo => $valor) $stmt->bindValue(':' . $campo, $valor, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $_SESSION['msg'] = 'Veículo atualizado com sucesso.';
        header('Location: exibirVei.php'); exit;
    } catch (Throwable $e) {
        error_log('Erro ao atualizar veículo: ' . $e->getMessage());
        $_SESSION['msg'] = 'Não foi possível atualizar o veículo. Verifique se placa, chassi ou Renavam já estão cadastrados.';
        header('Location: AtualizaVei.php?id=' . (int)$id); exit;
    }
}
if (!$id) { $_SESSION['msg'] = 'Veículo inválido.'; header('Location: exibirVei.php'); exit; }
$stmt = $conn2->prepare('SELECT id,nome,preco,placa,km,ano,chassi,cor,tipo,renavam,foto FROM veiculo WHERE id=:id LIMIT 1');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$veiculo = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$veiculo) { $_SESSION['msg'] = 'Veículo não encontrado.'; header('Location: exibirVei.php'); exit; }
function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#090909"><title>Editar veículo | Voinich Motors</title><style>
:root{color-scheme:dark;--red:#df2028;--bg:#090909;--muted:#aaa}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -15%,rgba(160,0,0,.2),transparent 48%),var(--bg);color:#f5f5f5;font-family:Segoe UI,Arial,sans-serif}.topbar{padding:14px clamp(18px,5vw,64px);display:flex;justify-content:space-between;align-items:center;gap:15px;background:#080808;border-bottom:1px solid #702026}.brand{font-weight:900;letter-spacing:2px;color:white;text-decoration:none}.brand span{color:#f0444b}.back{color:#ff777c;text-decoration:none;font-size:13px}main{width:min(850px,calc(100% - 32px));margin:38px auto 55px}.eyebrow{color:#f0444b;font-size:10px;font-weight:800;letter-spacing:2px}h1{margin:8px 0}.sub{color:var(--muted);margin:0 0 22px}.panel{padding:clamp(18px,4vw,30px);border:1px solid #303030;border-radius:15px;background:linear-gradient(145deg,#1d1d1d,#111)}.fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.field{display:flex;flex-direction:column;gap:7px}.full{grid-column:1/-1}label{font-size:12px;color:#ddd;font-weight:700}input{width:100%;padding:12px;border:1px solid #414141;border-radius:8px;background:#101010;color:white;font-size:14px}input:focus{outline:none;border-color:var(--red)}.photo{display:flex;align-items:center;gap:14px;margin:0 0 18px;color:#aaa;font-size:12px}.photo img{width:110px;height:76px;object-fit:cover;border-radius:8px;border:1px solid #333}.buttons{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}.btn{border:0;border-radius:8px;padding:12px 18px;font-weight:800;cursor:pointer;text-decoration:none}.save{background:var(--red);color:white}.cancel{background:#292929;color:white}.notice{padding:12px 14px;margin-bottom:15px;border:1px solid #69272c;background:#2a1113;border-radius:8px;color:#ffd5d7}@media(max-width:600px){.fields{grid-template-columns:1fr}.full{grid-column:auto}.topbar{align-items:flex-start;flex-direction:column}}
</style></head><body>
<header class="topbar"><a class="brand" href="devs.php">VOINICH <span>MOTORS</span></a><a class="back" href="exibirVei.php">← Voltar para veículos</a></header>
<main><span class="eyebrow">ESTOQUE · INVENTÁRIO</span><h1>Editar veículo</h1><p class="sub">Atualize as informações do veículo selecionado.</p>
<?php if(isset($_SESSION['msg'])): ?><div class="notice"><?php echo h($_SESSION['msg']); unset($_SESSION['msg']); ?></div><?php endif; ?>
<section class="panel">
<?php if(!empty($veiculo['foto']) && is_file(__DIR__ . '/imagens/' . $id . '/' . basename($veiculo['foto']))): ?><div class="photo"><img src="<?php echo h('imagens/' . $id . '/' . rawurlencode(basename($veiculo['foto']))); ?>" alt="Foto atual"><span>Foto atual do veículo. Para trocar a imagem, utilize a opção de edição de foto.</span></div><?php endif; ?>
<form method="POST" action="AtualizaVei.php"><input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['admin_csrf_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$id; ?>"><div class="fields">
<div class="field full"><label for="nome">Nome do veículo</label><input id="nome" name="nome" required value="<?php echo h($veiculo['nome']); ?>"></div>
<div class="field"><label for="preco">Preço</label><input id="preco" name="preco" required value="<?php echo h($veiculo['preco']); ?>"></div>
<div class="field"><label for="placa">Placa</label><input id="placa" name="placa" required value="<?php echo h($veiculo['placa']); ?>"></div>
<div class="field"><label for="km">Quilometragem</label><input id="km" name="km" required value="<?php echo h($veiculo['km']); ?>"></div>
<div class="field"><label for="ano">Ano</label><input id="ano" name="ano" required value="<?php echo h($veiculo['ano']); ?>"></div>
<div class="field"><label for="chassi">Chassi</label><input id="chassi" name="chassi" required value="<?php echo h($veiculo['chassi']); ?>"></div>
<div class="field"><label for="cor">Cor</label><input id="cor" name="cor" required value="<?php echo h($veiculo['cor']); ?>"></div>
<div class="field"><label for="tipo">Tipo</label><input id="tipo" name="tipo" required value="<?php echo h($veiculo['tipo']); ?>"></div>
<div class="field"><label for="renavam">Renavam</label><input id="renavam" name="renavam" required value="<?php echo h($veiculo['renavam']); ?>"></div>
</div><div class="buttons"><button class="btn save" type="submit">Salvar alterações</button><a class="btn cancel" href="exibirVei.php">Cancelar</a></div></form></section></main></body></html>