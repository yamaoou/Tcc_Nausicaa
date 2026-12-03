<?php
// Funções usadas por todas as páginas do painel.

session_set_cookie_params([
    "lifetime" => 0,
    "path"     => "/",
    "httponly" => true,
    "samesite" => "Lax",
]);
session_start();

require_once __DIR__ . "/conexao.php";

// Caminho de backend/admin (ou backend/acesso) até a pasta do site
$SITE = "../../frontend/";

// Escapa texto antes de mostrar na tela (evita XSS)
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, "UTF-8");
}

function ir($url)
{
    header("Location: " . $url);
    exit;
}

function tamanho($texto)
{
    return function_exists("mb_strlen") ? mb_strlen($texto, "UTF-8") : strlen($texto);
}

// Lê um campo de texto do formulário (já sem espaços nas pontas)
function texto_post($campo)
{
    return (isset($_POST[$campo]) && is_string($_POST[$campo])) ? trim($_POST[$campo]) : "";
}

// Texto vazio vira NULL no banco
function ou_nulo($texto)
{
    return $texto === "" ? null : $texto;
}

// Aceita só endereço http(s) ou caminho de arquivo (bloqueia "javascript:" etc.)
function url_ok($valor)
{
    if ($valor === "") {
        return true;
    }
    return (bool) preg_match('#^(https?://\S+|[\p{L}\p{N}_./%-]+)$#u', $valor);
}

/* ---------- mensagens de aviso (aparecem uma vez) ---------- */

function aviso_definir($mensagem, $tipo = "ok")
{
    $_SESSION["aviso"] = [$tipo, $mensagem];
}

function aviso_mostrar()
{
    if (!empty($_SESSION["aviso"])) {
        echo '<p class="aviso ' . e($_SESSION["aviso"][0]) . '">' . e($_SESSION["aviso"][1]) . '</p>';
        unset($_SESSION["aviso"]);
    }
}

/* ---------- proteção contra CSRF (formulários forjados) ---------- */

function token()
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(16));
    }
    return $_SESSION["csrf"];
}

function campo_token()
{
    return '<input type="hidden" name="csrf" value="' . e(token()) . '">';
}

function conferir_token()
{
    $enviado = isset($_POST["csrf"]) && is_string($_POST["csrf"]) ? $_POST["csrf"] : "";
    if ($enviado === "" || !hash_equals(token(), $enviado)) {
        http_response_code(400);
        die("Requisição inválida. Volte, recarregue a página e tente de novo.");
    }
}

// Resposta em JSON (usada pelas páginas de api/)
function json_resposta($dados, $status = 200)
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------- controle de acesso ---------- */

function exigir_admin()
{
    global $pdo;

    if (empty($_SESSION["usuario_id"])) {
        ir("../acesso/login.php");
    }

    // confere no banco (se o usuário foi apagado ou rebaixado, perde o acesso)
    $st = $pdo->prepare("SELECT tipo FROM usuarios WHERE id = ?");
    $st->execute([(int) $_SESSION["usuario_id"]]);
    $u = $st->fetch();

    if (!$u) {
        session_destroy();
        ir("../acesso/login.php");
    }

    if ($u["tipo"] !== "admin") {
        http_response_code(403);
        die('Acesso restrito a administradores. <a href="../acesso/sair.php">Sair</a>');
    }
}
