<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ========== CONFIGURAÇÃO ==========
// ALTERE ISSO PARA SUA SENHA SEGURA
$CODIGO_ACESSO = "1234";

// ========== PROCESSAMENTO ==========
$acao = isset($_POST['acao']) ? $_POST['acao'] : null;

switch ($acao) {
    case 'verificar_acesso':
        verificarAcesso();
        break;
    
    case 'logout':
        logout();
        break;
    
    default:
        echo json_encode(['erro' => 'Ação não reconhecida']);
}

function verificarAcesso() {
    global $CODIGO_ACESSO;
    
    $codigo = isset($_POST['codigo']) ? trim($_POST['codigo']) : '';
    
    if (empty($codigo)) {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Código vazio']);
        return;
    }
    
    if ($codigo === $CODIGO_ACESSO) {
        // Gerar token seguro
        $token = bin2hex(random_bytes(32));
        
        // Você pode salvar o token em banco de dados se quiser
        // Por enquanto, retornamos para o cliente armazenar
        
        echo json_encode([
            'sucesso' => true,
            'token' => $token,
            'mensagem' => 'Acesso concedido'
        ]);
    } else {
        http_response_code(401);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Código de acesso inválido'
        ]);
    }
}

function logout() {
    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Desconectado com sucesso'
    ]);
}
?>
