<?php
// ===============================
// CONFIGURAÇÕES / CORS
// ===============================
$origem = $_SERVER['HTTP_ORIGIN'] ?? '';
header("Access-Control-Allow-Origin: $origem");

$permitidas = [
    'http://192.168.0.10',                     // IP real do seu PC
    'https://mtzeventos.wuaze.com',
];


if (in_array($origem, $permitidas)) {
    header("Access-Control-Allow-Origin: $origem");
} else {
    header("Access-Control-Allow-Origin: *"); // pode deixar assim enquanto testa
}

header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ===============================
// CAMINHOS
// ===============================
$arquivo = __DIR__ . '/dados.json';
$logFile = __DIR__ . '/api.log';

// ===============================
// FUNÇÃO DE LOG
// ===============================
function logMsg($msg) {
    global $logFile;
    $data = date('Y-m-d H:i:s');
    @file_put_contents($logFile, "[$data] $msg\n", FILE_APPEND);
}

logMsg("Requisição: " . $_SERVER['REQUEST_METHOD']);

// ===============================
// GARANTIR ARQUIVO BASE
// ===============================
if (!file_exists($arquivo)) {
    file_put_contents($arquivo, json_encode([
        "locadores" => [],
        "pecas" => [],
        "locacoes" => [],
        "devolucoes" => []
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// ===============================
// GET → CARREGAR DADOS
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $conteudo = file_get_contents($arquivo);

    if ($conteudo === false) {
        logMsg("Erro ao ler dados.json");
        http_response_code(500);
        echo json_encode(["erro" => "Erro ao ler arquivo"]);
        exit;
    }

    echo $conteudo;
    exit;
}

// ===============================
// POST → SALVAR DADOS
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $json = file_get_contents("php://input");
    if (empty($json)) {
        http_response_code(400);
        echo json_encode(["erro" => "Nenhum dado recebido"]);
        exit;
    }

    $dadosRecebidos = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(["erro" => "JSON inválido"]);
        exit;
    }

    // Ler dados atuais
    $dadosAtuais = json_decode(file_get_contents($arquivo), true);
    if (!is_array($dadosAtuais)) {
        $dadosAtuais = [
            "locadores" => [],
            "pecas" => [],
            "locacoes" => [],
            "devolucoes" => []
        ];
    }

    // Mesclar dados
    foreach (["locadores", "pecas", "locacoes", "devolucoes"] as $chave) {
        if (isset($dadosRecebidos[$chave]) && is_array($dadosRecebidos[$chave])) {
            $dadosAtuais[$chave] = $dadosRecebidos[$chave];
        }
    }

    // Salvar
    $salvo = file_put_contents(
        $arquivo,
        json_encode($dadosAtuais, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );

    if ($salvo === false) {
        logMsg("Erro ao salvar dados.json");
        http_response_code(500);
        echo json_encode(["erro" => "Falha ao salvar"]);
        exit;
    }

    logMsg("Dados salvos com sucesso");
    echo json_encode([
        "sucesso" => true,
        "bytes" => $salvo
    ]);
    exit;
}

// ===============================
// MÉTODO NÃO PERMITIDO
// ===============================
http_response_code(405);
echo json_encode(["erro" => "Método não permitido"]);
exit;
