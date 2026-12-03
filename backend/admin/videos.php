<?php
require_once "../includes/funcoes.php";
exigir_admin();

// CRUD de VÍDEOS:  ?acao=listar (padrão) | novo | editar&id=N
// Vídeo SEM guerra vinculada = vídeo da página inicial do site.

$acao  = isset($_GET["acao"]) ? $_GET["acao"] : "listar";
$id    = (int) (isset($_GET["id"]) ? $_GET["id"] : 0);
$erros = [];
$reg   = null;

$guerras = $pdo->query("SELECT id, nome FROM guerras ORDER BY nome")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    conferir_token();
    $qual = isset($_POST["acao"]) ? $_POST["acao"] : "";

    /* ---------- EXCLUIR ---------- */
    if ($qual === "excluir") {
        $st = $pdo->prepare("DELETE FROM videos WHERE id = ?");
        $st->execute([(int) $_POST["id"]]);
        aviso_definir("Vídeo excluído.");
        ir("videos.php");
    }

    /* ---------- SALVAR ---------- */
    if ($qual === "salvar") {

        $id = (int) (isset($_POST["id"]) ? $_POST["id"] : 0);

        $reg = [
            "titulo"    => texto_post("titulo"),
            "descricao" => texto_post("descricao"),
            "url"       => texto_post("url"),
            "id_guerra" => texto_post("id_guerra"),
        ];

        if ($reg["titulo"] === "" || tamanho($reg["titulo"]) > 150) {
            $erros[] = "Informe o título (até 150 caracteres).";
        }
        if ($reg["url"] === "" || tamanho($reg["url"]) > 500 || !url_ok($reg["url"])) {
            $erros[] = "Informe o endereço do vídeo (link http(s) ou caminho do arquivo).";
        }

        $idGuerra = null;
        if ($reg["id_guerra"] !== "") {
            if (!ctype_digit($reg["id_guerra"])) {
                $erros[] = "Guerra inválida.";
            } else {
                $idGuerra = (int) $reg["id_guerra"];
            }
        }

        if (!$erros) {
            try {
                $valores = [$reg["titulo"], ou_nulo($reg["descricao"]), $reg["url"], $idGuerra];

                if ($id > 0) {
                    $valores[] = $id;
                    $st = $pdo->prepare("UPDATE videos SET titulo = ?, descricao = ?, url = ?, id_guerra = ? WHERE id = ?");
                    $st->execute($valores);
                    aviso_definir("Vídeo atualizado.");
                } else {
                    $st = $pdo->prepare("INSERT INTO videos (titulo, descricao, url, id_guerra) VALUES (?, ?, ?, ?)");
                    $st->execute($valores);
                    aviso_definir("Vídeo cadastrado.");
                }
                ir("videos.php");

            } catch (PDOException $ex) {
                error_log("[nausicaa] " . $ex->getMessage());
                $erros[] = "Não foi possível salvar. Confira os campos e tente de novo.";
            }
        }

        $acao = $id > 0 ? "editar" : "novo";
    }
}

if ($acao === "editar" && $reg === null) {
    $st = $pdo->prepare("SELECT * FROM videos WHERE id = ?");
    $st->execute([$id]);
    $reg = $st->fetch();
    if (!$reg) {
        aviso_definir("Vídeo não encontrado.", "erro");
        ir("videos.php");
    }
}
if ($acao === "novo" && $reg === null) {
    $reg = ["titulo" => "", "descricao" => "", "url" => "", "id_guerra" => ""];
}

$titulo = "Vídeos";
require "../includes/topo.php";

if ($acao === "novo" || $acao === "editar"):
?>
<h1><?= $acao === "novo" ? "Novo vídeo" : "Editar vídeo" ?></h1>
<p class="sub"><a href="videos.php">← Voltar para a lista</a></p>

<?php if ($erros): ?>
  <ul class="erros"><?php foreach ($erros as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="cartao" method="post" action="videos.php">
  <?= campo_token() ?>
  <input type="hidden" name="acao" value="salvar">
  <input type="hidden" name="id" value="<?= $acao === "editar" ? (int) $id : 0 ?>">

  <label>Título *
    <input type="text" name="titulo" maxlength="150" value="<?= e($reg["titulo"]) ?>" required>
  </label>

  <label>Endereço do vídeo * <small>(link ou caminho do arquivo, ex.: video/projeto.mp4)</small>
    <input type="text" name="url" maxlength="500" value="<?= e($reg["url"]) ?>" required>
  </label>

  <label>Legenda
    <textarea name="descricao" rows="3"><?= e($reg["descricao"]) ?></textarea>
  </label>

  <label>Guerra vinculada <small>(deixe em branco para ser o vídeo da página inicial)</small>
    <select name="id_guerra">
      <option value="">— nenhuma —</option>
      <?php foreach ($guerras as $g): ?>
        <option value="<?= (int) $g["id"] ?>" <?= (string) $reg["id_guerra"] === (string) $g["id"] ? "selected" : "" ?>><?= e($g["nome"]) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <button type="submit">Salvar</button>
  <a class="btn claro" href="videos.php">Cancelar</a>
</form>

<?php
else:
    $linhas = $pdo->query(
        "SELECT v.id, v.titulo, v.url, g.nome AS guerra
         FROM videos v LEFT JOIN guerras g ON g.id = v.id_guerra
         ORDER BY v.id DESC"
    )->fetchAll();
?>
<div class="barra">
  <div>
    <h1>Vídeos</h1>
    <p class="sub" style="margin:0">O vídeo sem guerra vinculada aparece na página inicial.</p>
  </div>
  <a class="btn" href="videos.php?acao=novo">+ Novo vídeo</a>
</div>

<?php if (!$linhas): ?>
  <p class="vazio">Nenhum vídeo cadastrado ainda.</p>
<?php else: ?>
<table>
  <thead><tr><th>#</th><th>Título</th><th>Endereço</th><th>Guerra</th><th>Ações</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td><?= (int) $l["id"] ?></td>
      <td><?= e($l["titulo"]) ?></td>
      <td><?= e($l["url"]) ?></td>
      <td><?= e($l["guerra"] !== null ? $l["guerra"] : "Página inicial") ?></td>
      <td class="acoes">
        <a class="btn claro peq" href="videos.php?acao=editar&amp;id=<?= (int) $l["id"] ?>">Editar</a>
        <form method="post" action="videos.php" onsubmit="return confirm('Excluir este vídeo?');">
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
