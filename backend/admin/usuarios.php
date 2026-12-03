<?php
require_once "../includes/funcoes.php";
exigir_admin();

// CRUD de USUÁRIOS:  ?acao=listar (padrão) | novo | editar&id=N
// Regras de segurança: você não pode excluir nem rebaixar a sua própria conta.

$meuId = (int) $_SESSION["usuario_id"];
$acao  = isset($_GET["acao"]) ? $_GET["acao"] : "listar";
$id    = (int) (isset($_GET["id"]) ? $_GET["id"] : 0);
$erros = [];
$reg   = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    conferir_token();
    $qual = isset($_POST["acao"]) ? $_POST["acao"] : "";

    /* ---------- EXCLUIR ---------- */
    if ($qual === "excluir") {
        $alvo = (int) $_POST["id"];
        if ($alvo === $meuId) {
            aviso_definir("Você não pode excluir a sua própria conta.", "erro");
        } else {
            $st = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $st->execute([$alvo]);
            aviso_definir("Usuário excluído.");
        }
        ir("usuarios.php");
    }

    /* ---------- SALVAR ---------- */
    if ($qual === "salvar") {

        $id = (int) (isset($_POST["id"]) ? $_POST["id"] : 0);

        $reg = [
            "nome"  => texto_post("nome"),
            "email" => texto_post("email"),
            "tipo"  => texto_post("tipo"),
        ];
        $senha = isset($_POST["senha"]) && is_string($_POST["senha"]) ? $_POST["senha"] : "";

        if ($reg["nome"] === "" || tamanho($reg["nome"]) > 100) {
            $erros[] = "Informe o nome (até 100 caracteres).";
        }
        if (!filter_var($reg["email"], FILTER_VALIDATE_EMAIL) || tamanho($reg["email"]) > 150) {
            $erros[] = "Informe um e-mail válido.";
        }
        if (!in_array($reg["tipo"], ["admin", "usuario"], true)) {
            $erros[] = "Escolha o tipo de usuário.";
        }
        if ($id === 0 && strlen($senha) < 8) {
            $erros[] = "A senha deve ter pelo menos 8 caracteres.";
        }
        if ($id > 0 && $senha !== "" && strlen($senha) < 8) {
            $erros[] = "A nova senha deve ter pelo menos 8 caracteres (ou deixe em branco para manter).";
        }
        if ($id === $meuId && $reg["tipo"] !== "admin") {
            $erros[] = "Você não pode tirar o seu próprio acesso de administrador.";
        }

        if (!$erros) {
            // e-mail não pode repetir
            $st = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ?");
            $st->execute([$reg["email"], $id]);
            if ($st->fetch()) {
                $erros[] = "Já existe um usuário com este e-mail.";
            }
        }

        if (!$erros) {
            try {
                if ($id > 0) {
                    if ($senha !== "") {
                        $st = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ?, tipo = ?, senha = ? WHERE id = ?");
                        $st->execute([$reg["nome"], $reg["email"], $reg["tipo"], password_hash($senha, PASSWORD_DEFAULT), $id]);
                    } else {
                        $st = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ?, tipo = ? WHERE id = ?");
                        $st->execute([$reg["nome"], $reg["email"], $reg["tipo"], $id]);
                    }
                    aviso_definir("Usuário atualizado.");
                } else {
                    $st = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, tipo) VALUES (?, ?, ?, ?)");
                    $st->execute([$reg["nome"], $reg["email"], password_hash($senha, PASSWORD_DEFAULT), $reg["tipo"]]);
                    aviso_definir("Usuário cadastrado.");
                }
                ir("usuarios.php");

            } catch (PDOException $ex) {
                error_log("[nausicaa] " . $ex->getMessage());
                $erros[] = "Não foi possível salvar. Confira os campos e tente de novo.";
            }
        }

        $acao = $id > 0 ? "editar" : "novo";
    }
}

if ($acao === "editar" && $reg === null) {
    $st = $pdo->prepare("SELECT id, nome, email, tipo FROM usuarios WHERE id = ?");
    $st->execute([$id]);
    $reg = $st->fetch();
    if (!$reg) {
        aviso_definir("Usuário não encontrado.", "erro");
        ir("usuarios.php");
    }
}
if ($acao === "novo" && $reg === null) {
    $reg = ["nome" => "", "email" => "", "tipo" => "usuario"];
}

$titulo = "Usuários";
require "../includes/topo.php";

if ($acao === "novo" || $acao === "editar"):
?>
<h1><?= $acao === "novo" ? "Novo usuário" : "Editar usuário" ?></h1>
<p class="sub"><a href="usuarios.php">← Voltar para a lista</a></p>

<?php if ($erros): ?>
  <ul class="erros"><?php foreach ($erros as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="cartao" method="post" action="usuarios.php">
  <?= campo_token() ?>
  <input type="hidden" name="acao" value="salvar">
  <input type="hidden" name="id" value="<?= $acao === "editar" ? (int) $id : 0 ?>">

  <label>Nome *
    <input type="text" name="nome" maxlength="100" value="<?= e($reg["nome"]) ?>" required>
  </label>

  <label>E-mail *
    <input type="email" name="email" maxlength="150" value="<?= e($reg["email"]) ?>" required>
  </label>

  <label>Tipo
    <select name="tipo">
      <option value="usuario" <?= $reg["tipo"] === "usuario" ? "selected" : "" ?>>Usuário</option>
      <option value="admin"   <?= $reg["tipo"] === "admin"   ? "selected" : "" ?>>Administrador</option>
    </select>
  </label>

  <label>Senha <small><?= $acao === "editar" ? "(deixe em branco para manter a atual)" : "(mínimo 8 caracteres)" ?></small>
    <input type="password" name="senha" autocomplete="new-password" <?= $acao === "novo" ? "required" : "" ?>>
  </label>

  <button type="submit">Salvar</button>
  <a class="btn claro" href="usuarios.php">Cancelar</a>
</form>

<?php
else:
    $linhas = $pdo->query("SELECT id, nome, email, tipo, criado_em FROM usuarios ORDER BY id")->fetchAll();
?>
<div class="barra">
  <div>
    <h1>Usuários</h1>
    <p class="sub" style="margin:0">Só administradores acessam este painel.</p>
  </div>
  <a class="btn" href="usuarios.php?acao=novo">+ Novo usuário</a>
</div>

<table>
  <thead><tr><th>#</th><th>Nome</th><th>E-mail</th><th>Tipo</th><th>Criado em</th><th>Ações</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td><?= (int) $l["id"] ?></td>
      <td><?= e($l["nome"]) ?></td>
      <td><?= e($l["email"]) ?></td>
      <td><?= $l["tipo"] === "admin" ? "Administrador" : "Usuário" ?></td>
      <td><?= e($l["criado_em"]) ?></td>
      <td class="acoes">
        <a class="btn claro peq" href="usuarios.php?acao=editar&amp;id=<?= (int) $l["id"] ?>">Editar</a>
        <?php if ((int) $l["id"] !== $meuId): ?>
        <form method="post" action="usuarios.php" onsubmit="return confirm('Excluir este usuário?');">
          <?= campo_token() ?>
          <input type="hidden" name="acao" value="excluir">
          <input type="hidden" name="id" value="<?= (int) $l["id"] ?>">
          <button class="perigo" type="submit">Excluir</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php require "../includes/rodape.php"; ?>
