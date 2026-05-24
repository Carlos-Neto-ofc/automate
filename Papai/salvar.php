<?php
$servidor = "localhost";
$usuario  = "root";
$senha    = "";
$banco    = "db_automacao";

$conexao = mysqli_connect($servidor, $usuario, $senha, $banco);

if (!$conexao) {
    die("Falha na conexão com o banco de dados: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $mensagem = $_POST['mensagem'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $data     = $_POST['data'] ?? '';
    $hora     = $_POST['hora'] ?? '';
    $caminho_final_arquivo = null;
    $arquivo_payload = null; // Variável que vai armazenar o Base64 para o n8n

    if (!empty($data)) {
        $partesData = explode('/', $data);
        if (count($partesData) == 3) {
            $data = $partesData[2] . '-' . $partesData[1] . '-' . $partesData[0];
        }
    }

    if (isset($_FILES['arquivo']) && $_FILES['arquivo']['error'] == 0) {
        $pasta_destino = "uploads/";
        if (!is_dir($pasta_destino)) {
            mkdir($pasta_destino, 0777, true);
        }
        $nome_original = $_FILES['arquivo']['name'];
        
        // Extrai a extensão do arquivo de forma segura e padroniza em minúsculas
        $extensao = strtolower(pathinfo($nome_original, PATHINFO_EXTENSION)); 
        
        $novo_nome = uniqid() . "_" . $nome_original; 
        $caminho_final_arquivo = $pasta_destino . $novo_nome;
        
        // Move o arquivo para a sua pasta local normalmente (salva no seu servidor)
        if (move_uploaded_file($_FILES['arquivo']['tmp_name'], $caminho_final_arquivo)) {
            
            // Lê o conteúdo binário do arquivo salvo
            $conteudo_binario = file_get_contents($caminho_final_arquivo);
            
            // Converte para Base64 e remove quebras de linha ou espaços indesejados nas pontas
            $base64_puro = trim(base64_encode($conteudo_binario));
            
            // Mapeia o MIME-type correto baseado na extensão real do arquivo
            $tipo_mime = "image/jpeg"; // Tipo padrão caso não caia nos filtros abaixo
            if ($extensao === "png")  $tipo_mime = "image/png";
            if ($extensao === "gif")  $tipo_mime = "image/gif";
            if ($extensao === "mp4")  $tipo_mime = "video/mp4";
            if ($extensao === "webm") $tipo_mime = "video/webm";
            
            // Monta o Data URL estrito e limpo sem caracteres ocultos espalhados
            $arquivo_payload = "data:" . $tipo_mime . ";base64," . $base64_puro;
        }
    }

    // Faz o escape apenas para salvar com segurança no Banco de Dados
    $mensagem_banco = mysqli_real_escape_string($conexao, $mensagem);
    $telefone_banco = mysqli_real_escape_string($conexao, $telefone);

    $sql = "INSERT INTO tbl_envios (mensagem, telefone, data_envio, hora_envio, caminho_arquivo) 
            VALUES ('$mensagem_banco', '$telefone_banco', '$data', '$hora', '$caminho_final_arquivo')";

    if (mysqli_query($conexao, $sql)) {
        
        $url_n8n = "https://carlosnetodev.app.n8n.cloud/webhook-test/9b54e056-9d0b-4e9e-9631-baac69366792"; 
        
        // Enviamos os dados limpos originais para o n8n não receber barras extras do SQL escape
        $dados_para_n8n = [
            'mensagem' => $mensagem,
            'telefone' => $telefone,
            'data_envio' => $data,
            'hora_envio' => $hora,
            'arquivo' => $arquivo_payload // Aqui vai a string Base64 limpa e higienizada!
        ];

        $ch = curl_init($url_n8n);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dados_para_n8n));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
        curl_exec($ch);
        curl_close($ch);

        echo "<h2>Agendamento realizado com sucesso!</h2>";
        echo "<p>Os dados foram salvos localmente e o arquivo foi enviado em Base64 para o n8n!</p>";
        echo "<br><a href='index.html' style='padding: 10px 20px; background: #007BFF; color: white; text-decoration: none; border-radius: 5px;'>Fazer Novo Agendamento</a>";
    } else {
        echo "Erro ao salvar na tabela: " . mysqli_error($conexao);
    }

    mysqli_close($conexao);

} else {
    echo "Acesso inválido! Envie o formulário primeiro.";
}
?>