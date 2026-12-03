<?php
require_once "../includes/funcoes.php";

// ?voltar=site -> depois do login, volta para o site (usado pelo quiz)
$voltar = (isset($_GET["voltar"]) && $_GET["voltar"] === "site") ? "site" : "";

// Para onde ir depois de entrar: administrador vai ao painel; os demais voltam ao site
function destino_apos_login($voltar)
{
    $eAdmin = (isset($_SESSION["usuario_tipo"]) && $_SESSION["usuario_tipo"] === "admin");
    return ($eAdmin && $voltar === "") ? "../admin/painel.php" : $GLOBALS["SITE"] . "index.html#quiz";
}

if (!empty($_SESSION["usuario_id"])) {
    ir(destino_apos_login($voltar));
}

$erro = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    conferir_token();

    $email = texto_post("email");
    $senha = isset($_POST["senha"]) && is_string($_POST["senha"]) ? $_POST["senha"] : "";

    $st = $pdo->prepare("SELECT id, nome, senha, tipo FROM usuarios WHERE email = ?");
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && password_verify($senha, $u["senha"])) {
        session_regenerate_id(true);
        $_SESSION["usuario_id"]   = (int) $u["id"];
        $_SESSION["usuario_nome"] = $u["nome"];
        $_SESSION["usuario_tipo"] = $u["tipo"];
        ir(destino_apos_login($voltar));
    }

    $erro = "E-mail ou senha incorretos.";
}

$titulo = "Entrar";
$semMenu = true;
require "../includes/topo.php";
?>
<div class="centro">
  <h1>Entrar</h1>
  <p class="sub"><?= $voltar === "site" ? "Entre para guardar o resultado dos seus quizzes." : "Acesso ao painel de administração." ?></p>

  <?php if ($erro): ?><p class="aviso erro"><?= e($erro) ?></p><?php endif; ?>

  <form class="cartao" method="post" action="login.php<?= $voltar === "site" ? "?voltar=site" : "" ?>">
    <?= campo_token() ?>
    <label>E-mail
      <input type="email" name="email" value="<?= e($email) ?>" required autofocus>
    </label>
    <label>Senha
      <input type="password" name="senha" required>
    </label>
    <button type="submit">Entrar</button>
  </form>

  <p class="dica">Ainda não tem conta? <a href="cadastro.php<?= $voltar === "site" ? "?voltar=site" : "" ?>">Cadastre-se</a>.
  O primeiro usuário cadastrado vira administrador.</p>
</div>
<?php require "../includes/rodape.php"; ?>
