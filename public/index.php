<!-- //http://127.0.0.1/importarSped/public/index.php -->
<!-- CNPJ TESTE: 33702028000987 -->
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importacao de Ajuste SPED</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .progress { height: 25px; border-radius: 12px; }
        .step-icon { font-size: 1.5rem; margin-right: 10px; }
        .status-item { padding: 10px; border-bottom: 1px solid #eee; }
        .status-item:last-child { border-bottom: none; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card p-4">
                <h2 class="text-center mb-4">
                    <i class="bi bi-file-earmark-arrow-up text-primary"></i>
                    Importacao de Ajuste SPED
                </h2>

                <form id="importForm" class="mb-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">ID da Empresa</label>
                            <input type="text" name="empresa" class="form-control" required placeholder="Ex: 123">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">CNPJ da Empresa</label>
                            <input type="text" name="cnpj" class="form-control" required placeholder="Apenas numeros">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Arquivo ZIP (SPED TXT)</label>
                            <input type="file" name="arquivo" class="form-control" accept=".zip" required>
                        </div>
                        <div class="col-12 text-center mt-4">
                            <button type="submit" class="btn btn-primary btn-lg px-5" id="btnImportar">
                                <i class="bi bi-cloud-upload"></i> Iniciar Importacao
                            </button>
                        </div>
                    </div>
                </form>

                <div id="progressSection" style="display: none;">
                    <hr>
                    <h5 class="mb-3">Status do Processamento</h5>

                    <div class="progress mb-3">
                        <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%">0%</div>
                    </div>

                    <div id="statusLog" class="bg-light p-3 rounded border">
                        <!-- Logs de status aparecerao aqui -->
                    </div>
                </div>

                <div id="pgdasRedirectSection" class="alert alert-success mt-4" style="display:none;">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div>
                            <h5 class="alert-heading mb-1">
                                <i class="bi bi-file-earmark-spreadsheet"></i>
                                PGDAS-D disponivel
                            </h5>
                            <p class="mb-0">Abra a tela do PGDAS-D para consultar os valores e baixar o CSV.</p>
                        </div>
                        <a id="btnAbrirPgdas" href="#" class="btn btn-success btn-lg">
                            <i class="bi bi-box-arrow-up-right"></i>
                            Abrir PGDAS-D
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    const $form = $('#importForm');
    const $btn = $('#btnImportar');
    const $progressSection = $('#progressSection');
    const $progressBar = $('#progressBar');
    const $statusLog = $('#statusLog');
    const $pgdasRedirectSection = $('#pgdasRedirectSection');
    const $btnAbrirPgdas = $('#btnAbrirPgdas');

    function addLog(msg, type = 'info') {
        const icon = type === 'success' ? 'check-circle-fill text-success' :
                     (type === 'error' ? 'exclamation-triangle-fill text-danger' : 'info-circle-fill text-primary');
        $statusLog.append(`<div class="status-item"><i class="bi bi-${icon} step-icon"></i> ${msg}</div>`);
        $statusLog.scrollTop($statusLog[0].scrollHeight);
    }

    function updateProgress(percent, text) {
        $progressBar.removeClass('bg-danger').css('width', percent + '%').text(text || percent + '%');
    }

    $form.on('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const importId = Date.now();
        formData.append('id', importId);
        formData.append('acao', 'upload');

        $btn.prop('disabled', true);
        $progressSection.show();
        $pgdasRedirectSection.hide();
        $statusLog.empty();
        updateProgress(0, 'Iniciando...');

        addLog('Enviando arquivo para o servidor...');
        $.ajax({
            url: 'processar.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.status === 'success') {
                    updateProgress(33, 'Upload concluido');
                    addLog('Arquivo enviado com sucesso.', 'success');
                    unzipFile(formData);
                } else {
                    handleError(res.msg);
                }
            },
            error: function() { handleError('Erro na comunicacao com o servidor (Upload)'); }
        });
    });

    function unzipFile(formData) {
        formData.set('acao', 'unzip');
        addLog('Extraindo arquivos do ZIP...');

        $.ajax({
            url: 'processar.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.status === 'success') {
                    updateProgress(66, 'Extracao concluida');
                    addLog('Arquivos extraidos com sucesso.', 'success');
                    processSped(formData);
                } else {
                    handleError(res.msg);
                }
            },
            error: function() { handleError('Erro na comunicacao com o servidor (Unzip)'); }
        });
    }

    function processSped(formData) {
        formData.set('acao', 'processaSped');
        addLog('Processando registros do SPED Fiscal...');

        $.ajax({
            url: 'processar.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.status === 'success') {
                    updateProgress(100, 'Concluido!');
                    addLog('Importacao finalizada com sucesso!', 'success');
                    $btn.prop('disabled', false).html('<i class="bi bi-check-all"></i> Nova Importacao');
                    mostrarBotaoPgdas();
                } else {
                    handleError(res.msg);
                }
            },
            error: function() { handleError('Erro na comunicacao com o servidor (Processamento)'); }
        });
    }

    function handleError(msg) {
        addLog('ERRO: ' + msg, 'error');
        $progressBar.addClass('bg-danger');
        $btn.prop('disabled', false);
    }

    function mostrarBotaoPgdas() {
        const empresa = $form.find('[name=empresa]').val();
        const cnpj = $form.find('[name=cnpj]').val();

        $btnAbrirPgdas.attr(
            'href',
            'pgdas.php?empresa=' + encodeURIComponent(empresa) + '&cnpj=' + encodeURIComponent(cnpj)
        );
        $pgdasRedirectSection.show();
        $('html, body').animate({ scrollTop: $pgdasRedirectSection.offset().top - 20 }, 400);
    }
});
</script>

</body>
</html>
