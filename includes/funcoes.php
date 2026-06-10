<?php
function post($key, $default = '') {
    return isset($_POST[$key]) ? $_POST[$key] : $default;
}

function removerAcentos($string) {
    return preg_replace(
        array("/(á|à|ã|â|ä)/", "/(Á|À|Ã|Â|Ä)/", "/(é|è|ê|ë)/", "/(É|È|Ê|Ë)/", "/(í|ì|î|ï)/", "/(Í|Ì|Î|Ï)/", "/(ó|ò|õ|ô|ö)/", "/(Ó|Ò|Õ|Ô|Ö)/", "/(ú|ù|û|ü)/", "/(Ú|Ù|Û|Ü)/", "/(ñ)/", "/(Ñ)/", "/(ç)/", "/(Ç)/"),
        explode(" ", "a A e E i I o O u U n N c C"),
        $string
    );
}

function converterArquivoParaUtf8($caminhoArquivo) {
    $conteudo = file_get_contents($caminhoArquivo);
    $encoding = mb_detect_encoding($conteudo, 'UTF-8, ISO-8859-1', true);
    
    if ($encoding != 'UTF-8') {
        $conteudoUtf8 = mb_convert_encoding($conteudo, 'UTF-8', $encoding);
        file_put_contents($caminhoArquivo, $conteudoUtf8);
    }
}

function tabelaExiste($tabela, $banco, $conn) {
    try {
        $result = $conn->query("SELECT 1 FROM $banco.$tabela LIMIT 1");
    } catch (Exception $e) {
        return false;
    }
    return $result !== false;
}
?>