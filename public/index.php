<!-- //http://127.0.0.1/importarSped/public/index.php -->
<!-- CNPJ TESTE: 33702028000987 -->
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importação de Ajuste SPED</title>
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
                    Importação de Ajuste SPED
                </h2>

                <form id="importForm" class="mb-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">ID da Empresa</label>
                            <input type="text" name="empresa" class="form-control" required placeholder="Ex: 123">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">CNPJ da Empresa</label>
                            <input type="text" name="cnpj" class="form-control" required placeholder="Apenas números">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Arquivo ZIP (SPED TXT)</label>
                            <input type="file" name="arquivo" class="form-control" accept=".zip" required>
                        </div>
                        <div class="col-12 text-center mt-4">
                            <button type="submit" class="btn btn-primary btn-lg px-5" id="btnImportar">
                                <i class="bi bi-cloud-upload"></i> Iniciar Importação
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
                        <!-- Logs de status aparecerão aqui -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Painel PGDAS-D ────────────────────────────────────────────────── -->
    <div class="row justify-content-center mt-4" id="pgdasSection" style="display:none !important;">
        <div class="col-md-10">
            <div class="card p-4">
                <h4 class="mb-3">
                    <i class="bi bi-file-earmark-spreadsheet text-success"></i>
                    Exportar para PGDAS-D
                </h4>

                <div class="row g-3 align-items-end mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Período de Apuração</label>
                        <select id="selectPa" class="form-select">
                            <option value="">-- selecione --</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button id="btnGerarPgdas" class="btn btn-success">
                            <i class="bi bi-search"></i> Gerar Resumo
                        </button>
                    </div>
                    <div class="col-auto">
                        <form id="formCsv" method="POST" action="processar.php" target="_blank">
                            <input type="hidden" name="acao"    value="pgdasCsv">
                            <input type="hidden" name="empresa" id="csvEmpresa">
                            <input type="hidden" name="cnpj"    id="csvCnpj">
                            <input type="hidden" name="pa"      id="csvPa">
                            <button type="submit" id="btnBaixarCsv" class="btn btn-outline-success" disabled>
                                <i class="bi bi-download"></i> Baixar CSV
                            </button>
                        </form>
                    </div>
                </div>

                <div id="pgdasResultado" style="display:none;">

                    <!-- Cabeçalho da empresa -->
                    <div class="alert alert-light border mb-3" id="pgdasEmpresa"></div>

                    <!-- Cards de totais -->
                    <div class="row g-3 mb-4" id="pgdasCards"></div>

                    <!-- Tabela por atividade -->
                    <h6 class="mt-3">Receita por Atividade <small class="text-muted">(base: CFOP)</small></h6>
                    <table class="table table-sm table-bordered mb-4" id="tblAtividade">
                        <thead class="table-dark">
                            <tr><th>Atividade</th><th class="text-end">Valor (R$)</th></tr>
                        </thead>
                        <tbody></tbody>
                    </table>

                    <!-- Tabela detalhe CFOP -->
                    <h6>Detalhe por CFOP</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered" id="tblCfop">
                            <thead class="table-secondary">
                                <tr>
                                    <th>CFOP</th>
                                    <th>Atividade</th>
                                    <th class="text-end">Vl. Operação</th>
                                    <th class="text-end">BC ICMS</th>
                                    <th class="text-end">ICMS</th>
                                    <th class="text-end">BC ICMS-ST</th>
                                    <th class="text-end">ICMS-ST</th>
                                    <th class="text-end">IPI</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                </div><!-- /pgdasResultado -->
            </div>
        </div>
    </div>

    <!-- placeholder para fechar o container aberto antes -->
    <div style="display:none">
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

    function addLog(msg, type = 'info') {
        const icon = type === 'success' ? 'check-circle-fill text-success' : 
                     (type === 'error' ? 'exclamation-triangle-fill text-danger' : 'info-circle-fill text-primary');
        $statusLog.append(`<div class="status-item"><i class="bi bi-${icon} step-icon"></i> ${msg}</div>`);
        $statusLog.scrollTop($statusLog[0].scrollHeight);
    }

    function updateProgress(percent, text) {
        $progressBar.css('width', percent + '%').text(text || percent + '%');
    }

    $form.on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const importId = Date.now();
        formData.append('id', importId);
        formData.append('acao', 'upload');

        $btn.prop('disabled', true);
        $progressSection.show();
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
                    updateProgress(33, 'Upload concluído');
                    addLog('Arquivo enviado com sucesso.', 'success');
                    unzipFile(formData);
                } else {
                    handleError(res.msg);
                }
            },
            error: function() { handleError('Erro na comunicação com o servidor (Upload)'); }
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
                    updateProgress(66, 'Extração concluída');
                    addLog('Arquivos extraídos com sucesso.', 'success');
                    processSped(formData);
                } else {
                    handleError(res.msg);
                }
            },
            error: function() { handleError('Erro na comunicação com o servidor (Unzip)'); }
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
                    updateProgress(100, 'Concluído!');
                    addLog('Importação finalizada com sucesso!', 'success');
                    $btn.prop('disabled', false).html('<i class="bi bi-check-all"></i> Nova Importação');
                    mostrarPainelPgdas(formData);
                } else {
                    handleError(res.msg);
                }
            },
            error: function() { handleError('Erro na comunicação com o servidor (Processamento)'); }
        });
    }

    function handleError(msg) {
        addLog('ERRO: ' + msg, 'error');
        $progressBar.addClass('bg-danger');
        $btn.prop('disabled', false);
    }

    // ── Exibe painel PGDAS após conclusão ─────────────────────────────────
    function mostrarPainelPgdas(formData) {
        const empresa  = $form.find('[name=empresa]').val();
        const cnpj     = $form.find('[name=cnpj]').val();

        $('#csvEmpresa').val(empresa);
        $('#csvCnpj').val(cnpj);

        const payload = new FormData();
        payload.append('acao',    'pgdasPeriodos');
        payload.append('empresa', empresa);
        payload.append('cnpj',    cnpj);

        $.ajax({
            url: 'processar.php', type: 'POST',
            data: payload, processData: false, contentType: false,
            success: function(res) {
                if (res.status !== 'success') return;
                const $sel = $('#selectPa').empty().append('<option value="">-- selecione --</option>');
                (res.periodos || []).forEach(function(pa) {
                    $sel.append($('<option>').val(pa).text(formatarPa(pa)));
                });
                // pré-seleciona o único período quando há só um
                if (res.periodos.length === 1) $sel.val(res.periodos[0]);
                $('#pgdasSection').css('display', '').removeClass('d-none');
                $('html, body').animate({ scrollTop: $('#pgdasSection').offset().top - 20 }, 400);
            }
        });
    }

    function formatarPa(pa) {
        if (!pa || pa.length < 6) return pa;
        return pa.substring(0, 2) + '/' + pa.substring(2);
    }

    function moeda(val) {
        return 'R$ ' + parseFloat(val || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 });
    }

    // ── Botão Gerar Resumo ────────────────────────────────────────────────
    $('#btnGerarPgdas').on('click', function() {
        const pa      = $('#selectPa').val();
        const empresa = $('#csvEmpresa').val();
        const cnpj    = $('#csvCnpj').val();
        if (!pa) { alert('Selecione um período.'); return; }

        $('#csvPa').val(pa);

        const payload = new FormData();
        payload.append('acao',    'pgdasDados');
        payload.append('empresa', empresa);
        payload.append('cnpj',    cnpj);
        payload.append('pa',      pa);

        $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Aguarde...');

        $.ajax({
            url: 'processar.php', type: 'POST',
            data: payload, processData: false, contentType: false,
            success: function(res) {
                $('#btnGerarPgdas').prop('disabled', false).html('<i class="bi bi-search"></i> Gerar Resumo');
                if (res.status !== 'success') { alert('Erro: ' + res.msg); return; }
                renderizarPgdas(res.dados);
                $('#btnBaixarCsv').prop('disabled', false);
            },
            error: function() {
                $('#btnGerarPgdas').prop('disabled', false).html('<i class="bi bi-search"></i> Gerar Resumo');
                alert('Erro na comunicação com o servidor.');
            }
        });
    });

    function renderizarPgdas(d) {
        const t = d.totais;
        const e = d.empresa;

        // Empresa
        $('#pgdasEmpresa').html(
            '<strong>' + (e.nome || '') + '</strong> &nbsp;|&nbsp; CNPJ: ' + (e.cnpj || '') +
            ' &nbsp;|&nbsp; UF: ' + (e.uf || '') +
            ' &nbsp;|&nbsp; Período: ' + formatarPa(d.pa)
        );

        // Cards de totais principais
        const cards = [
            { label: 'Receita Bruta Total',          val: t.receitaBrutaTotal,  cor: 'primary' },
            { label: 'Receita de Exportação',         val: t.receitaExportacao, cor: 'info'    },
            { label: 'Receita c/ ST',                 val: t.receitaSt,         cor: 'warning' },
            { label: 'Devoluções / Cancelamentos',    val: t.vlDevolucao,       cor: 'danger'  },
            { label: 'ICMS-ST destacado',             val: t.vlIcmsSt,          cor: 'secondary'},
            { label: 'PIS',                           val: t.vlPis,             cor: 'secondary'},
            { label: 'COFINS',                        val: t.vlCofins,          cor: 'secondary'},
        ];
        const $cards = $('#pgdasCards').empty();
        cards.forEach(function(c) {
            $cards.append(
                '<div class="col-md-4 col-6">' +
                '<div class="card border-' + c.cor + ' text-center p-2">' +
                '<div class="small text-muted">' + c.label + '</div>' +
                '<div class="fw-bold fs-6 text-' + c.cor + '">' + moeda(c.val) + '</div>' +
                '</div></div>'
            );
        });

        // Tabela atividade
        const ativ   = d.porAtividade;
        const labels = {
            comercio:'Comércio', industria:'Indústria', servicos:'Serviços',
            transporte:'Transporte', exportacao:'Exportação', st:'ST (Subst. Tributária)', outros:'Outros'
        };
        const $tbAv = $('#tblAtividade tbody').empty();
        Object.keys(labels).forEach(function(k) {
            if ((ativ[k] || 0) === 0) return;
            $tbAv.append('<tr><td>' + labels[k] + '</td><td class="text-end">' + moeda(ativ[k]) + '</td></tr>');
        });

        // Tabela CFOP
        const $tbCf = $('#tblCfop tbody').empty();
        (d.porCfop || []).forEach(function(r) {
            $tbCf.append('<tr>' +
                '<td><strong>' + r.cfop + '</strong></td>' +
                '<td>' + r.atividade + '</td>' +
                '<td class="text-end">' + moeda(r.vlOpr)      + '</td>' +
                '<td class="text-end">' + moeda(r.vlBcIcms)   + '</td>' +
                '<td class="text-end">' + moeda(r.vlIcms)     + '</td>' +
                '<td class="text-end">' + moeda(r.vlBcIcmsSt) + '</td>' +
                '<td class="text-end">' + moeda(r.vlIcmsSt)   + '</td>' +
                '<td class="text-end">' + moeda(r.vlIpi)      + '</td>' +
            '</tr>');
        });

        $('#pgdasResultado').show();
    }
});
</script>

</body>
</html>