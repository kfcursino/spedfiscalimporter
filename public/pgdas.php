<?php
$empresa = isset($_GET['empresa']) ? preg_replace('/\D+/', '', $_GET['empresa']) : '';
$cnpj = isset($_GET['cnpj']) ? preg_replace('/\D+/', '', $_GET['cnpj']) : '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PGDAS-D</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .metric-card { min-height: 92px; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-11">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h2 class="mb-1">
                        <i class="bi bi-file-earmark-spreadsheet text-success"></i>
                        PGDAS-D
                    </h2>
                    <div class="text-muted">Resumo de receitas para declaracao</div>
                </div>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Voltar
                </a>
            </div>

            <div class="card p-4">
                <div id="alertaPgdas" class="alert alert-warning" style="display:none;"></div>

                <div class="row g-3 align-items-end mb-3">
                    <div class="col-md-3">
                        <label class="form-label">ID da Empresa</label>
                        <input type="text" id="empresa" class="form-control" value="<?php echo htmlspecialchars($empresa); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">CNPJ da Empresa</label>
                        <input type="text" id="cnpj" class="form-control" value="<?php echo htmlspecialchars($cnpj); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Periodo de Apuracao</label>
                        <select id="selectPa" class="form-select">
                            <option value="">-- selecione --</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button id="btnCarregarPeriodos" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-clockwise"></i>
                            Periodos
                        </button>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <button id="btnGerarPgdas" class="btn btn-success">
                        <i class="bi bi-search"></i>
                        Gerar Resumo
                    </button>
                    <form id="formCsv" method="POST" action="processar.php" target="_blank">
                        <input type="hidden" name="acao" value="pgdasCsv">
                        <input type="hidden" name="empresa" id="csvEmpresa">
                        <input type="hidden" name="cnpj" id="csvCnpj">
                        <input type="hidden" name="pa" id="csvPa">
                        <button type="submit" id="btnBaixarCsv" class="btn btn-outline-success" disabled>
                            <i class="bi bi-download"></i>
                            Baixar CSV
                        </button>
                    </form>
                </div>

                <!-- Painel SERPRO -->
                <div id="painelSerpro" style="display:none;" class="mt-4 border-top pt-4">
                    <h6 class="mb-3">
                        <i class="bi bi-send text-primary"></i>
                        Integracao SERPRO
                        <span id="serpro-badge-ambiente" class="badge bg-warning text-dark ms-2" style="display:none;"></span>
                    </h6>

                    <div id="alertaSerpro" class="alert" style="display:none;"></div>

                    <div class="d-flex flex-wrap gap-2">
                        <button id="btnSerproConsultar" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-search"></i>
                            Consultar Situacao
                        </button>
                        <button id="btnSerproCalculo" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-calculator"></i>
                            Calcular DAS
                        </button>
                        <button id="btnSerproTransmitir" class="btn btn-primary btn-sm">
                            <i class="bi bi-send-fill"></i>
                            Transmitir PGDAS-D
                        </button>
                    </div>

                    <div id="serpro-resultado" class="mt-3" style="display:none;">
                        <pre id="serpro-json" class="bg-light border rounded p-3 small" style="max-height:320px; overflow-y:auto; white-space:pre-wrap;"></pre>
                    </div>
                </div>

                <div id="pgdasResultado" style="display:none;">
                    <div class="alert alert-light border mb-3" id="pgdasEmpresa"></div>

                    <div class="row g-3 mb-4" id="pgdasCards"></div>

                    <h6 class="mt-3">Receita por Atividade <small class="text-muted">(base: CFOP)</small></h6>
                    <table class="table table-sm table-bordered mb-4" id="tblAtividade">
                        <thead class="table-dark">
                            <tr><th>Atividade</th><th class="text-end">Valor (R$)</th></tr>
                        </thead>
                        <tbody></tbody>
                    </table>

                    <h6>Detalhe por CFOP</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered" id="tblCfop">
                            <thead class="table-secondary">
                                <tr>
                                    <th>CFOP</th>
                                    <th>Atividade</th>
                                    <th class="text-end">Vl. Operacao</th>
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
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    const $empresa = $('#empresa');
    const $cnpj = $('#cnpj');
    const $selectPa = $('#selectPa');
    const $alerta = $('#alertaPgdas');

    function showAlert(msg, type = 'warning') {
        $alerta.removeClass('alert-warning alert-danger alert-info')
            .addClass('alert-' + type)
            .text(msg)
            .show();
    }

    function hideAlert() {
        $alerta.hide().text('');
    }

    function formatarPa(pa) {
        if (!pa || pa.length < 6) return pa;
        return pa.substring(0, 2) + '/' + pa.substring(2);
    }

    function moeda(val) {
        return 'R$ ' + parseFloat(val || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 });
    }

    function validarEmpresa() {
        if (!$empresa.val()) {
            showAlert('Informe o ID da empresa para carregar o PGDAS-D.');
            return false;
        }
        return true;
    }

    function atualizarCamposCsv() {
        $('#csvEmpresa').val($empresa.val());
        $('#csvCnpj').val($cnpj.val());
        $('#csvPa').val($selectPa.val());
    }

    function carregarPeriodos() {
        if (!validarEmpresa()) return;

        hideAlert();
        $('#btnBaixarCsv').prop('disabled', true);
        $('#pgdasResultado').hide();
        $selectPa.empty().append('<option value="">Carregando...</option>');

        const payload = new FormData();
        payload.append('acao', 'pgdasPeriodos');
        payload.append('empresa', $empresa.val());
        payload.append('cnpj', $cnpj.val());

        $.ajax({
            url: 'processar.php',
            type: 'POST',
            data: payload,
            processData: false,
            contentType: false,
            success: function(res) {
                $selectPa.empty().append('<option value="">-- selecione --</option>');
                if (res.status !== 'success') {
                    showAlert('Erro: ' + res.msg, 'danger');
                    return;
                }

                if (!res.periodos || res.periodos.length === 0) {
                    showAlert('Nenhum periodo encontrado para esta empresa.', 'info');
                    return;
                }

                res.periodos.forEach(function(pa) {
                    $selectPa.append($('<option>').val(pa).text(formatarPa(pa)));
                });
                if (res.periodos.length === 1) $selectPa.val(res.periodos[0]);
                atualizarCamposCsv();
            },
            error: function() {
                $selectPa.empty().append('<option value="">-- selecione --</option>');
                showAlert('Erro na comunicacao com o servidor.', 'danger');
            }
        });
    }

    $('#btnCarregarPeriodos').on('click', carregarPeriodos);
    $selectPa.on('change', atualizarCamposCsv);
    $empresa.add($cnpj).on('change keyup', atualizarCamposCsv);

    $('#btnGerarPgdas').on('click', function() {
        const pa = $selectPa.val();
        if (!validarEmpresa()) return;
        if (!pa) {
            showAlert('Selecione um periodo.');
            return;
        }

        hideAlert();
        atualizarCamposCsv();

        const payload = new FormData();
        payload.append('acao', 'pgdasDados');
        payload.append('empresa', $empresa.val());
        payload.append('cnpj', $cnpj.val());
        payload.append('pa', pa);

        $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Aguarde...');

        $.ajax({
            url: 'processar.php',
            type: 'POST',
            data: payload,
            processData: false,
            contentType: false,
            success: function(res) {
                $('#btnGerarPgdas').prop('disabled', false).html('<i class="bi bi-search"></i> Gerar Resumo');
                if (res.status !== 'success') {
                    showAlert('Erro: ' + res.msg, 'danger');
                    return;
                }
                renderizarPgdas(res.dados);
                $('#btnBaixarCsv').prop('disabled', false);
            },
            error: function() {
                $('#btnGerarPgdas').prop('disabled', false).html('<i class="bi bi-search"></i> Gerar Resumo');
                showAlert('Erro na comunicacao com o servidor.', 'danger');
            }
        });
    });

    function renderizarPgdas(d) {
        const t = d.totais;
        const e = d.empresa;

        $('#pgdasEmpresa').html(
            '<strong>' + (e.nome || '') + '</strong> &nbsp;|&nbsp; CNPJ: ' + (e.cnpj || '') +
            ' &nbsp;|&nbsp; UF: ' + (e.uf || '') +
            ' &nbsp;|&nbsp; Periodo: ' + formatarPa(d.pa)
        );

        const cards = [
            { label: 'Receita Bruta Total', val: t.receitaBrutaTotal, cor: 'primary' },
            { label: 'Receita de Exportacao', val: t.receitaExportacao, cor: 'info' },
            { label: 'Receita c/ ST', val: t.receitaSt, cor: 'warning' },
            { label: 'Devolucoes / Cancelamentos', val: t.vlDevolucao, cor: 'danger' },
            { label: 'ICMS-ST destacado', val: t.vlIcmsSt, cor: 'secondary' },
            { label: 'PIS', val: t.vlPis, cor: 'secondary' },
            { label: 'COFINS', val: t.vlCofins, cor: 'secondary' },
        ];

        const $cards = $('#pgdasCards').empty();
        cards.forEach(function(c) {
            $cards.append(
                '<div class="col-md-4 col-6">' +
                '<div class="card metric-card border-' + c.cor + ' text-center p-3">' +
                '<div class="small text-muted">' + c.label + '</div>' +
                '<div class="fw-bold fs-6 text-' + c.cor + '">' + moeda(c.val) + '</div>' +
                '</div></div>'
            );
        });

        const ativ = d.porAtividade || {};
        const labels = {
            comercio: 'Comercio',
            industria: 'Industria',
            servicos: 'Servicos',
            transporte: 'Transporte',
            exportacao: 'Exportacao',
            st: 'ST (Subst. Tributaria)',
            outros: 'Outros'
        };

        const $tbAv = $('#tblAtividade tbody').empty();
        Object.keys(labels).forEach(function(k) {
            if ((ativ[k] || 0) === 0) return;
            $tbAv.append('<tr><td>' + labels[k] + '</td><td class="text-end">' + moeda(ativ[k]) + '</td></tr>');
        });
        if ($tbAv.children().length === 0) {
            $tbAv.append('<tr><td colspan="2" class="text-muted text-center">Sem valores por atividade.</td></tr>');
        }

        const $tbCf = $('#tblCfop tbody').empty();
        (d.porCfop || []).forEach(function(r) {
            $tbCf.append('<tr>' +
                '<td><strong>' + r.cfop + '</strong></td>' +
                '<td>' + r.atividade + '</td>' +
                '<td class="text-end">' + moeda(r.vlOpr) + '</td>' +
                '<td class="text-end">' + moeda(r.vlBcIcms) + '</td>' +
                '<td class="text-end">' + moeda(r.vlIcms) + '</td>' +
                '<td class="text-end">' + moeda(r.vlBcIcmsSt) + '</td>' +
                '<td class="text-end">' + moeda(r.vlIcmsSt) + '</td>' +
                '<td class="text-end">' + moeda(r.vlIpi) + '</td>' +
            '</tr>');
        });
        if ($tbCf.children().length === 0) {
            $tbCf.append('<tr><td colspan="8" class="text-muted text-center">Sem CFOPs para o periodo.</td></tr>');
        }

        $('#pgdasResultado').show();
        $('#painelSerpro').show();
    }

    atualizarCamposCsv();
    if ($empresa.val()) carregarPeriodos();

    // ── Integração SERPRO ─────────────────────────────────────────────────

    function serproAlerta(msg, tipo) {
        $('#alertaSerpro')
            .removeClass('alert-danger alert-success alert-info alert-warning')
            .addClass('alert-' + tipo)
            .text(msg)
            .show();
    }

    function serproMostrarJson(data, ambiente) {
        $('#serpro-json').text(JSON.stringify(data, null, 2));
        $('#serpro-resultado').show();

        var badges = {
            producao: { label: 'Producao', cor: 'bg-danger' },
            sandbox:  { label: 'Sandbox',  cor: 'bg-info text-dark' },
            trial:    { label: 'Trial',    cor: 'bg-warning text-dark' },
        };
        var b = badges[ambiente] || badges['trial'];
        $('#serpro-badge-ambiente')
            .removeClass('bg-danger bg-info bg-warning text-dark')
            .addClass(b.cor)
            .text(b.label)
            .show();
    }

    function serproPost(acao, $btn, labelOriginal) {
        var pa      = $selectPa.val();
        var empresa = $empresa.val();
        var cnpj    = $cnpj.val();

        if (!empresa) { showAlert('Informe o ID da empresa.'); return; }
        if (!pa)      { showAlert('Selecione um periodo.'); return; }
        if (!cnpj)    { showAlert('Informe o CNPJ.'); return; }

        $('#alertaSerpro').hide();
        $('#serpro-resultado').hide();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Aguarde...');

        var payload = new FormData();
        payload.append('acao', acao);
        payload.append('empresa', empresa);
        payload.append('cnpj', cnpj);
        payload.append('pa', pa);

        $.ajax({
            url: 'processar.php',
            type: 'POST',
            data: payload,
            processData: false,
            contentType: false,
            success: function(res) {
                $btn.prop('disabled', false).html(labelOriginal);
                if (res.status !== 'success') {
                    serproAlerta('Erro: ' + res.msg, 'danger');
                    return;
                }
                var resultado = res.situacao || res.resultado || res.calculo || {};
                serproMostrarJson(resultado, res.ambiente);
                serproAlerta('Operacao concluida com sucesso.', 'success');
            },
            error: function() {
                $btn.prop('disabled', false).html(labelOriginal);
                serproAlerta('Erro na comunicacao com o servidor.', 'danger');
            }
        });
    }

    $('#btnSerproConsultar').on('click', function() {
        serproPost('serproConsultar', $(this), '<i class="bi bi-search"></i> Consultar Situacao');
    });

    $('#btnSerproCalculo').on('click', function() {
        serproPost('serproCalculo', $(this), '<i class="bi bi-calculator"></i> Calcular DAS');
    });

    $('#btnSerproTransmitir').on('click', function() {
        if (!confirm('Confirma a transmissao do PGDAS-D para o SERPRO?\n\nEsta acao envia os dados ao fisco.')) return;
        serproPost('serproTransmitir', $(this), '<i class="bi bi-send-fill"></i> Transmitir PGDAS-D');
    });
});
</script>
</body>
</html>
