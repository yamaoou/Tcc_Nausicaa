<?php
require_once "../includes/funcoes.php";
exigir_admin();

// CRUD de GUERRAS:  ?acao=listar (padrão) | novo | editar&id=N
// (salvar e excluir chegam por POST)

$acao  = isset($_GET["acao"]) ? $_GET["acao"] : "listar";
$id    = (int) (isset($_GET["id"]) ? $_GET["id"] : 0);
$erros = [];
$reg   = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    conferir_token();
    $qual = isset($_POST["acao"]) ? $_POST["acao"] : "";

    /* ---------- EXCLUIR ---------- */
    if ($qual === "excluir") {
        $st = $pdo->prepare("DELETE FROM guerras WHERE id = ?");
        $st->execute([(int) $_POST["id"]]);
        aviso_definir("Guerra excluída.");
        ir("guerras.php");
    }

    /* ---------- SALVAR (novo ou edição) ---------- */
    if ($qual === "salvar") {

        $id = (int) (isset($_POST["id"]) ? $_POST["id"] : 0);

        $reg = [
            "nome"          => texto_post("nome"),
            "titulo"        => texto_post("titulo"),
            "periodo"       => texto_post("periodo"),
            "seculos"       => [],
            "descricao"     => texto_post("descricao"),
            "texto"         => texto_post("texto"),
            "causas"        => texto_post("causas"),
            "consequencias" => texto_post("consequencias"),
            "fontes"        => texto_post("fontes"),
            "imagem"        => texto_post("imagem"),
        ];

        if ($reg["nome"] === "" || tamanho($reg["nome"]) > 150) {
            $erros[] = "Informe o nome da guerra (até 150 caracteres).";
        }
        if (tamanho($reg["titulo"]) > 200) {
            $erros[] = "O título deve ter até 200 caracteres.";
        }
        if (tamanho($reg["periodo"]) > 100) {
            $erros[] = "O período deve ter até 100 caracteres.";
        }
        // séculos marcados (tabela guerras_seculos)
        $marcados = (isset($_POST["seculos"]) && is_array($_POST["seculos"])) ? $_POST["seculos"] : [];
        foreach ($marcados as $sc) {
            if (is_string($sc) && in_array($sc, ["20", "21"], true)) {
                $reg["seculos"][] = (int) $sc;
            }
        }
        $reg["seculos"] = array_values(array_unique($reg["seculos"]));
        if (!$reg["seculos"]) {
            $erros[] = "Marque pelo menos um século.";
        }
        if (tamanho($reg["imagem"]) > 500 || !url_ok($reg["imagem"])) {
            $erros[] = "Imagem: use um link http(s) ou um caminho como img/arquivo.webp.";
        }

        // fontes: cada linha "Título | https://link" (tabela fontes)
        $listaFontes = [];
        if ($reg["fontes"] !== "") {
            foreach (preg_split('/\r\n|\r|\n/', $reg["fontes"]) as $n => $linha) {
                $linha = trim($linha);
                if ($linha === "") {
                    continue;
                }
                $pos = strrpos($linha, "|");
                $tit = trim($pos === false ? $linha : substr($linha, 0, $pos));
                $url = trim($pos === false ? $linha : substr($linha, $pos + 1));
                if (!preg_match('#^https?://\S+$#', $url) || $tit === "" || tamanho($tit) > 300 || tamanho($url) > 500) {
                    $erros[] = "Fontes, linha " . ($n + 1) . ": use o formato  Título | https://link";
                    break;
                }
                $listaFontes[] = [$tit, $url];
            }
        }

        if (!$erros) {
            try {
                $pdo->beginTransaction();

                $campos = [
                    $reg["nome"],
                    ou_nulo($reg["titulo"]),
                    ou_nulo($reg["periodo"]),
                    ou_nulo($reg["descricao"]),
                    ou_nulo($reg["causas"]),
                    ou_nulo($reg["consequencias"]),
                    ou_nulo($reg["texto"]),
                    ou_nulo($reg["imagem"]),
                ];

                if ($id > 0) {
                    $campos[] = $id;
                    $st = $pdo->prepare(
                        "UPDATE guerras SET nome = ?, titulo = ?, periodo = ?, descricao = ?,
                                causas = ?, consequencias = ?, texto = ?, imagem = ?
                         WHERE id = ?"
                    );
                    $st->execute($campos);
                    $mensagem = "Guerra atualizada.";
                } else {
                    $st = $pdo->prepare(
                        "INSERT INTO guerras (nome, titulo, periodo, descricao, causas, consequencias, texto, imagem)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $st->execute($campos);
                    $id = (int) $pdo->lastInsertId();
                    $mensagem = "Guerra cadastrada.";
                }

                // séculos: apaga os antigos e grava os marcados
                $pdo->prepare("DELETE FROM guerras_seculos WHERE id_guerra = ?")->execute([$id]);
                $stS = $pdo->prepare("INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (?, ?)");
                foreach ($reg["seculos"] as $sc) {
                    $stS->execute([$id, $sc]);
                }

                // fontes: apaga as antigas e grava as da lista
                $pdo->prepare("DELETE FROM fontes WHERE id_guerra = ?")->execute([$id]);
                $stF = $pdo->prepare("INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (?, ?, ?, ?)");
                foreach ($listaFontes as $k => $f) {
                    $stF->execute([$id, $f[0], $f[1], $k + 1]);
                }

                $pdo->commit();

                aviso_definir($mensagem);
                ir("guerras.php");

            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log("[nausicaa] " . $ex->getMessage());
                $erros[] = "Não foi possível salvar. Confira os campos e tente de novo.";
            }
        }

        // deu erro: mostra o formulário de novo com o que foi digitado
        $acao = $id > 0 ? "editar" : "novo";
    }
}

/* ---------- carregar dados para o formulário ---------- */
if ($acao === "editar" && $reg === null) {
    $st = $pdo->prepare("SELECT * FROM guerras WHERE id = ?");
    $st->execute([$id]);
    $reg = $st->fetch();
    if (!$reg) {
        aviso_definir("Guerra não encontrada.", "erro");
        ir("guerras.php");
    }

    $st = $pdo->prepare("SELECT id_seculo FROM guerras_seculos WHERE id_guerra = ? ORDER BY id_seculo");
    $st->execute([$id]);
    $reg["seculos"] = array_map("intval", array_column($st->fetchAll(), "id_seculo"));

    $st = $pdo->prepare("SELECT titulo, url FROM fontes WHERE id_guerra = ? ORDER BY ordem, id");
    $st->execute([$id]);
    $linhasFontes = [];
    foreach ($st->fetchAll() as $f) {
        $linhasFontes[] = $f["titulo"] . " | " . $f["url"];
    }
    $reg["fontes"] = implode("\n", $linhasFontes);
}
if ($acao === "novo" && $reg === null) {
    $reg = ["nome" => "", "titulo" => "", "periodo" => "", "seculos" => [21], "descricao" => "",
            "texto" => "", "causas" => "", "consequencias" => "", "fontes" => "", "imagem" => ""];
}

$titulo = "Guerras";
require "../includes/topo.php";

if ($acao === "novo" || $acao === "editar"):
?>
<h1><?= $acao === "novo" ? "Nova guerra" : "Editar guerra" ?></h1>
<p class="sub"><a href="guerras.php">← Voltar para a lista</a></p>

<?php if ($erros): ?>
  <ul class="erros"><?php foreach ($erros as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="cartao" method="post" action="guerras.php">
  <?= campo_token() ?>
  <input type="hidden" name="acao" value="salvar">
  <input type="hidden" name="id" value="<?= $acao === "editar" ? (int) $id : 0 ?>">

  <label>Nome *
    <input type="text" name="nome" maxlength="150" value="<?= e($reg["nome"]) ?>" required>
  </label>

  <label>Título na página <small>(se ficar vazio, usa o nome)</small>
    <input type="text" name="titulo" maxlength="200" value="<?= e($reg["titulo"]) ?>">
  </label>

  <div class="linha2">
    <label>Período <small>(ex.: 1914–1918)</small>
      <input type="text" name="periodo" maxlength="100" value="<?= e($reg["periodo"]) ?>">
    </label>
    <label>Século(s)
      <span style="display:block;margin-top:8px;font-weight:400">
        <input type="checkbox" name="seculos[]" value="20" <?= in_array(20, $reg["seculos"], true) ? "checked" : "" ?>> Século XX
        &nbsp;&nbsp;
        <input type="checkbox" name="seculos[]" value="21" <?= in_array(21, $reg["seculos"], true) ? "checked" : "" ?>> Século XXI
      </span>
    </label>
  </div>

  <label>Descrição curta <small>(aparece no carrossel e nas listas)</small>
    <textarea name="descricao" rows="3"><?= e($reg["descricao"]) ?></textarea>
  </label>

  <label>Texto da página <small>(separe os parágrafos com uma linha em branco)</small>
    <textarea name="texto" rows="10"><?= e($reg["texto"]) ?></textarea>
  </label>

  <div class="linha2">
    <label>Causas <small>(opcional; entra no fim do texto)</small>
      <textarea name="causas" rows="4"><?= e($reg["causas"]) ?></textarea>
    </label>
    <label>Consequências <small>(opcional; entra no fim do texto)</small>
      <textarea name="consequencias" rows="4"><?= e($reg["consequencias"]) ?></textarea>
    </label>
  </div>

  <label>Fontes <small>(uma por linha: Título | https://link)</small>
    <textarea name="fontes" rows="5"><?= e($reg["fontes"]) ?></textarea>
  </label>

  <label>Imagem <small>(caminho como img/guerra.webp, ou link https://...)</small>
    <input type="text" name="imagem" maxlength="500" value="<?= e($reg["imagem"]) ?>">
  </label>

  <button type="submit">Salvar</button>
  <a class="btn claro" href="guerras.php">Cancelar</a>
</form>

<?php
else:
    $linhas = $pdo->query(
        "SELECT g.id, g.nome, g.periodo,
                (SELECT GROUP_CONCAT(s.nome ORDER BY s.id SEPARATOR ' e ')
                 FROM guerras_seculos gs JOIN seculos s ON s.id = gs.id_seculo
                 WHERE gs.id_guerra = g.id) AS seculos
         FROM guerras g ORDER BY g.id"
    )->fetchAll();
?>
<div class="barra">
  <div>
    <h1>Guerras</h1>
    <p class="sub" style="margin:0">Conflitos do acervo. O que você cadastrar aparece na página inicial.</p>
  </div>
  <a class="btn" href="guerras.php?acao=novo">+ Nova guerra</a>
</div>

<?php if (!$linhas): ?>
  <p class="vazio">Nenhuma guerra cadastrada ainda.</p>
<?php else: ?>
<table>
  <thead><tr><th>#</th><th>Nome</th><th>Período</th><th>Século(s)</th><th>Ações</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td><?= (int) $l["id"] ?></td>
      <td><?= e($l["nome"]) ?></td>
      <td><?= e($l["periodo"]) ?></td>
      <td><?= $l["seculos"] !== null ? "Séc. " . e($l["seculos"]) : "—" ?></td>
      <td class="acoes">
        <a class="btn claro peq" href="<?= e($SITE) ?>conteudo.html?id=a<?= (int) $l["id"] ?>" target="_blank">Ver no site</a>
        <a class="btn claro peq" href="guerras.php?acao=editar&amp;id=<?= (int) $l["id"] ?>">Editar</a>
        <form method="post" action="guerras.php" onsubmit="return confirm('Excluir esta guerra?');">
          <?= campo_token() ?>
          <input type="hidden" name="acao" value="excluir">
          <input type="hidden" name="id" value="<?= (int) $l["id"] ?>">
          <button class="perigo" type="submit">Excluir</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php endif; ?>

<?php require "../includes/rodape.php"; ?>
