<?php
header('Content-Type: application/json');

// 1. CONEXÃO COM O BANCO DE DADOS
$servidor = "localhost";
$usuario  = "root";
$senha    = "";
$banco    = "almoxarifado";

$conexao = new mysqli($servidor, $usuario, $senha, $banco);

if ($conexao->connect_error) {
    echo json_encode(["status" => "erro", "mensagem" => "Falha na conexão com o banco de dados local."]);
    exit;
}

// 2. RECEBENDO E TRATANDO OS DADOS POST
$nome      = $_POST['nomeItem'] ?? '';
$descricao = $_POST['descricaoItem'] ?? '';
$quantidade= $_POST['qtdItem'] ?? 0;

// 3. GERENCIANDO O ARQUIVO DE IMAGEM
$pasta_destino = "uploads/"; 
$arquivo_foto  = $_FILES['fotoItem'] ?? null;

if (!$arquivo_foto || $arquivo_foto['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["status" => "erro", "mensagem" => "A foto do item é obrigatória."]);
    exit;
}

if (!is_dir($pasta_destino)) {
    mkdir($pasta_destino, 0755, true);
}

$extensao = pathinfo($arquivo_foto['name'], PATHINFO_EXTENSION);
$novo_nome_foto = "item_" . uniqid() . "." . $extensao;
$caminho_final  = $pasta_destino . $novo_nome_foto;

// Move o arquivo temporário para a pasta definitiva
if (move_uploaded_file($arquivo_foto['tmp_name'], $caminho_final)) {
    
    // 4. PERSISTÊNCIA NO BANCO DE DADOS
    $stmt = $conexao->prepare("INSERT INTO produtos (nome, descricao, quantidade_inicial, imagem_url) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssis", $nome, $descricao, $quantidade, $caminho_final);

    if ($stmt->execute()) {
        echo json_encode(["status" => "sucesso", "mensagem" => "Item cadastrado com sucesso no estoque!"]);
    } else {
        echo json_encode(["status" => "erro", "mensagem" => "Erro ao salvar no banco: " . $stmt->error]);
    }
    
    $stmt->close();

} else {
    echo json_encode(["status" => "erro", "mensagem" => "Não foi possível salvar la imagem no servidor de uploads."]);
}

$conexao->close();
?>