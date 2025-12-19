<?php
header('Content-Type: application/json');

// CONFIGURAÇÃO
$CLIENT_ID = '981345912804-uim8kctqnts15kt6l8odhif3hil6udek.apps.googleusercontent.com';
$CLIENT_SECRET = 'XXXXXXX'; // Você precisa gerar isso
$PASTA_ID = '12wfY2YHERRAy1jTT92FA9JyXRjOYLePZ'; // SUA PASTA
$ARQUIVO_NOME = 'mtz_locacoes.json';
$ARQUIVO_LOCAL = 'mtz_locacoes.json';

$action = $_GET['action'] ?? '';

// Se não tiver token, salva localmente
if ($action === 'salvar') {
    $dados = file_get_contents('php://input');
    
    // Salva no servidor local
    file_put_contents($ARQUIVO_LOCAL, $dados);
    
    // Tenta salvar no Google Drive também
    try {
        $access_token = $_GET['token'] ?? '';
        if ($access_token) {
            salvarNoGoogleDrive($dados, $access_token, $PASTA_ID, $ARQUIVO_NOME);
        }
    } catch (Exception $e) {
        // Se falhar, continua com local
    }
    
    echo json_encode(['sucesso' => true]);
} 
elseif ($action === 'carregar') {
    // Carrega do servidor local
    if (file_exists($ARQUIVO_LOCAL)) {
        $dados = file_get_contents($ARQUIVO_LOCAL);
        echo $dados;
    } else {
        echo json_encode(['locadores' => [], 'pecas' => [], 'locacoes' => [], 'devolucoes' => []]);
    }
} 
else {
    echo json_encode(['erro' => 'Ação não reconhecida']);
}

function salvarNoGoogleDrive($dados, $access_token, $pastaId, $nomeArquivo) {
    // 1. Busca arquivo existente NA PASTA
    $query = urlencode("name='$nomeArquivo' and '$pastaId' in parents and trashed=false");
    $url = "https://www.googleapis.com/drive/v3/files?q=$query&spaces=drive&fields=files(id)&access_token=$access_token";
    
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 10
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if (!$response) {
        error_log("Erro ao buscar arquivo no Drive");
        return;
    }
    
    $json = json_decode($response, true);
    
    if (isset($json['files']) && count($json['files']) > 0) {
        // Arquivo existe - ATUALIZA
        $fileId = $json['files'][0]['id'];
        error_log("Arquivo encontrado: $fileId - Atualizando...");
        updateFile($fileId, $dados, $access_token);
    } else {
        // Arquivo não existe - CRIA
        error_log("Arquivo não encontrado - Criando novo...");
        createFile($dados, $pastaId, $nomeArquivo, $access_token);
    }
}

function updateFile($fileId, $dados, $access_token) {
    $url = "https://www.googleapis.com/upload/drive/v3/files/$fileId?uploadType=media&access_token=$access_token";
    
    $options = stream_context_create([
        'http' => [
            'method' => 'PATCH',
            'header' => 'Content-Type: application/json',
            'content' => $dados,
            'timeout' => 10
        ]
    ]);
    
    $response = @file_get_contents($url, false, $options);
    
    if ($response) {
        error_log("Arquivo atualizado com sucesso no Drive");
    } else {
        error_log("Erro ao atualizar arquivo no Drive");
    }
}

function createFile($dados, $pastaId, $nomeArquivo, $access_token) {
    $metadata = [
        'name' => $nomeArquivo,
        'mimeType' => 'application/json',
        'parents' => [$pastaId]
    ];
    
    $url = "https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&access_token=$access_token";
    
    $boundary = '===============7330845974216740156==';
    $body = "--$boundary\r\n";
    $body .= "Content-Type: application/json; charset=UTF-8\r\n\r\n";
    $body .= json_encode($metadata) . "\r\n";
    $body .= "--$boundary\r\n";
    $body .= "Content-Type: application/json\r\n\r\n";
    $body .= $dados . "\r\n";
    $body .= "--$boundary--";
    
    $options = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: multipart/related; boundary=$boundary",
            'content' => $body,
            'timeout' => 10
        ]
    ]);
    
    $response = @file_get_contents($url, false, $options);
    
    if ($response) {
        error_log("Arquivo criado com sucesso no Drive");
    } else {
        error_log("Erro ao criar arquivo no Drive");
    }
}
