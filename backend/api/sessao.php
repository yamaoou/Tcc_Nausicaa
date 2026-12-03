<?php
require_once "../includes/funcoes.php";

// Informa ao site se há alguém logado (usado pelo quiz).

if (empty($_SESSION["usuario_id"])) {
    json_resposta(["logado" => false]);
}

json_resposta([
    "logado" => true,
    "usuario" => [
        "id"   => (int) $_SESSION["usuario_id"],
        "nome" => isset($_SESSION["usuario_nome"]) ? $_SESSION["usuario_nome"] : "",
        "tipo" => isset($_SESSION["usuario_tipo"]) ? $_SESSION["usuario_tipo"] : "usuario",
    ],
]);
