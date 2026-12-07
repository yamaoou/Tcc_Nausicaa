<?php
require_once "../includes/funcoes.php";

$_SESSION = [];
session_destroy();

if (isset($_GET["voltar"]) && $_GET["voltar"] === "site") {
    ir($SITE . "index.html");
}

ir("login.php");
