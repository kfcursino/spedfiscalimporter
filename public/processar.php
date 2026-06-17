<?php
require_once '../config/conexao.php';
require_once '../includes/funcoes.php';
require_once '../src/importarSped.php';
require_once '../src/exportarPgdas.php';
require_once '../src/SerproApi.php';

set_time_limit(300);
ini_set('memory_limit', '512M');

// Download CSV deve sair antes de qualquer cabeçalho JSON
if (isset($_POST['acao']) && $_POST['acao'] === 'pgdasCsv') {
    $empresaId = isset($_POST['empresa']) ? $_POST['empresa'] : '';
    $pa        = isset($_POST['pa'])      ? $_POST['pa']      : '';
    try {
        $pgdas = new ExportarPgdas($conn, $empresaId);
        $csv   = $pgdas->gerarCsv($pa);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="pgdas_' . $empresaId . '_' . $pa . '.csv"');
        header('Cache-Control: no-cache, no-store');
        echo $csv;
    } catch (Exception $e) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    }
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

$acao = post('acao');
$empresaId = post('empresa');
$cnpj = post('cnpj');
$id = post('id');

$response = ['status' => 'success', 'id' => $id];

try {
    $basePath = dirname(__DIR__) . '/data/empresas/aju' . $empresaId . '/';
    
    if (!file_exists($basePath)) {
        mkdir($basePath, 0777, true);
    }

    $importer = new importarSped($conn, $empresaId, $cnpj);

    switch ($acao) {
        case 'upload':
            $importer->criarTabelas();
            
            if (isset($_FILES['arquivo'])) {
                $zipPath = $basePath . $id . '.zip';
                if (move_uploaded_file($_FILES['arquivo']['tmp_name'], $zipPath)) {
                    $response['msg'] = 'Upload concluído';
                } else {
                    throw new Exception('Falha ao mover arquivo enviado');
                }
            }
            break;

        case 'unzip':
            $zipPath = $basePath . $id . '.zip';
            $extractPath = $basePath . 'arquivos/';
            
            if (!file_exists($extractPath)) mkdir($extractPath, 0777, true);

            $zip = new ZipArchive;
            if ($zip->open($zipPath) === TRUE) {
                $zip->extractTo($extractPath);
                $zip->close();
                unlink($zipPath);
                $response['msg'] = 'Arquivo extraído com sucesso';
            } else {
                throw new Exception('Erro ao abrir arquivo ZIP');
            }
            break;

        case 'processaSped':
            $extractPath = $basePath . 'arquivos/';
            $arquivos = glob($extractPath . "*.{txt,TXT}", GLOB_BRACE);
            
            foreach ($arquivos as $arq) {
                converterArquivoParaUtf8($arq);
                $importer->processarArquivo($arq);
            }
            $response['msg'] = 'Processamento concluído';
            break;

        case 'pgdasPeriodos':
            $pgdas = new ExportarPgdas($conn, $empresaId);
            $response['periodos'] = $pgdas->periodos();
            break;

        case 'pgdasDados':
            $pa = post('pa');
            if (empty($pa)) throw new Exception('Período não informado');
            $pgdas = new ExportarPgdas($conn, $empresaId);
            $response['dados'] = $pgdas->exportar($pa);
            break;

        case 'serproConsultar':
            $pa = post('pa');
            if (empty($pa))   throw new Exception('Período não informado');
            if (empty($cnpj)) throw new Exception('CNPJ não informado');
            $serpro = serproFactory();
            $response['situacao']  = $serpro->consultarSituacao($cnpj, $pa);
            $response['ambiente']  = $serpro->getAmbiente();
            break;

        case 'serproTransmitir':
            $pa = post('pa');
            if (empty($pa))   throw new Exception('Período não informado');
            if (empty($cnpj)) throw new Exception('CNPJ não informado');
            $pgdas   = new ExportarPgdas($conn, $empresaId);
            $payload = $pgdas->formatarParaSerpro($pa);
            $serpro  = serproFactory();
            $response['payload']   = $payload;                               // para auditoria
            $response['resultado'] = $serpro->transmitirDeclaracao($payload);
            $response['ambiente']  = $serpro->getAmbiente();
            break;

        case 'serproCalculo':
            $pa = post('pa');
            if (empty($pa))   throw new Exception('Período não informado');
            if (empty($cnpj)) throw new Exception('CNPJ não informado');
            $serpro = serproFactory();
            $response['calculo']  = $serpro->calcularDas($cnpj, $pa);
            $response['ambiente'] = $serpro->getAmbiente();
            break;

        default:
            throw new Exception('Ação inválida');
    }
} catch (Exception $e) {
    $response = [
        'status' => 'error',
        'msg' => $e->getMessage(),
        'id' => $id
    ];
}

echo json_encode($response);

// ── Helpers ──────────────────────────────────────────────────────────────────

function serproFactory(): SerproApi {
    $cfg = require dirname(__DIR__) . '/config/serpro.php';

    if (empty($cfg['consumer_key']) || empty($cfg['consumer_secret'])) {
        throw new RuntimeException(
            'Credenciais SERPRO não configuradas. ' .
            'Edite config/serpro.php e informe consumer_key e consumer_secret.'
        );
    }

    return new SerproApi($cfg['consumer_key'], $cfg['consumer_secret'], $cfg['ambiente']);
}
?>
