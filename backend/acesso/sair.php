<?php
require_once "../includes/funcoes.php";

$_SESSION = [];
session_destroy();

ir("login.php");
