<?php

class ExportarPgdas {
    private $conn;
    private $banco;

    public function __construct($conn, $empresaId) {
        $this->conn = $conn;
        $this->banco = "aju" . $empresaId;
    }

    public function periodos() {
        $stmt = $this->conn->query(
            "SELECT DISTINCT pa FROM {$this->banco}.tbC100
             UNION
             SELECT DISTINCT pa FROM {$this->banco}.tbC350
             UNION
             SELECT DISTINCT pa FROM {$this->banco}.tbC800
             ORDER BY pa"
        );
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function exportar($pa) {
        return [
            'pa'         => $pa,
            'empresa'    => $this->dadosEmpresa(),
            'totais'     => $this->totais($pa),
            'porAtividade' => $this->porAtividade($pa),
            'porCfop'    => $this->porCfop($pa),
        ];
    }

    // ── Dados da empresa ────────────────────────────────────────────────────

    private function dadosEmpresa() {
        $stmt = $this->conn->query(
            "SELECT nome, cnpj, uf, ie, codMun,
                    DATE_FORMAT(dtIni, '%d/%m/%Y') AS dtIni,
                    DATE_FORMAT(dtFin, '%d/%m/%Y') AS dtFin
             FROM {$this->banco}.tb0000
             ORDER BY id0000 DESC LIMIT 1"
        );
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    // ── Totais consolidados ──────────────────────────────────────────────────

    private function totais($pa) {
        // NF-e saídas válidas
        $stmt = $this->conn->prepare(
            "SELECT
                COALESCE(SUM(vlDoc),      0) AS receitaBruta,
                COALESCE(SUM(vlDesc),     0) AS descontos,
                COALESCE(SUM(vlIcmsSt),   0) AS vlIcmsSt,
                COALESCE(SUM(vlPis),      0) AS vlPis,
                COALESCE(SUM(vlCofins),   0) AS vlCofins,
                COALESCE(SUM(vlIpi),      0) AS vlIpi,
                COUNT(*)                     AS qtd
             FROM {$this->banco}.tbC100
             WHERE pa = :pa AND indOper = '1' AND codSit NOT IN ('02','06')"
        );
        $stmt->execute([':pa' => $pa]);
        $nfe = $stmt->fetch(PDO::FETCH_ASSOC);

        // NF-e devoluções/cancelamentos (para informação)
        $stmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(vlDoc), 0) AS vlDevolucao, COUNT(*) AS qtd
             FROM {$this->banco}.tbC100
             WHERE pa = :pa AND indOper = '1' AND codSit IN ('02','06')"
        );
        $stmt->execute([':pa' => $pa]);
        $devolucoes = $stmt->fetch(PDO::FETCH_ASSOC);

        // NFC-e
        $stmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(vlDoc), 0) AS receitaBruta,
                    COALESCE(SUM(vlDesc), 0) AS descontos,
                    COUNT(*) AS qtd
             FROM {$this->banco}.tbC350 WHERE pa = :pa"
        );
        $stmt->execute([':pa' => $pa]);
        $nfce = $stmt->fetch(PDO::FETCH_ASSOC);

        // SAT / CF-e
        $stmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(vlCfe),  0) AS receitaBruta,
                    COALESCE(SUM(vlDesc), 0) AS descontos,
                    COALESCE(SUM(vlIcms), 0) AS vlIcms,
                    COUNT(*) AS qtd
             FROM {$this->banco}.tbC800 WHERE pa = :pa AND codSit NOT IN ('02','06')"
        );
        $stmt->execute([':pa' => $pa]);
        $sat = $stmt->fetch(PDO::FETCH_ASSOC);

        // Receita de exportação (CFOP 7xxx)
        $stmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(vlOpr), 0) AS total
             FROM {$this->banco}.tbC190
             WHERE pa = :pa AND cfop LIKE '7%'"
        );
        $stmt->execute([':pa' => $pa]);
        $exportacao = (float) $stmt->fetchColumn();

        // Receita com ICMS-ST (CFOP x4xx)
        $stmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(vlOpr), 0) AS total
             FROM {$this->banco}.tbC190
             WHERE pa = :pa AND (cfop LIKE '54%' OR cfop LIKE '64%' OR cfop LIKE '74%')"
        );
        $stmt->execute([':pa' => $pa]);
        $receitaSt = (float) $stmt->fetchColumn();

        $receitaBruta = ($nfe['receitaBruta'] ?? 0)
                      + ($nfce['receitaBruta'] ?? 0)
                      + ($sat['receitaBruta'] ?? 0);

        $descontos = ($nfe['descontos'] ?? 0)
                   + ($nfce['descontos'] ?? 0)
                   + ($sat['descontos'] ?? 0);

        return [
            'receitaBrutaTotal'    => round($receitaBruta, 2),
            'descontosTotal'       => round($descontos, 2),
            'receitaExportacao'    => round($exportacao, 2),
            'receitaSt'            => round($receitaSt, 2),
            'vlIcmsSt'             => round($nfe['vlIcmsSt'] ?? 0, 2),
            'vlPis'                => round($nfe['vlPis'] ?? 0, 2),
            'vlCofins'             => round($nfe['vlCofins'] ?? 0, 2),
            'vlIpi'                => round($nfe['vlIpi'] ?? 0, 2),
            'vlDevolucao'          => round($devolucoes['vlDevolucao'] ?? 0, 2),
            'qtdDevolucoes'        => (int)($devolucoes['qtd'] ?? 0),
            'porDocumento' => [
                'nfe'  => ['qtd' => (int)($nfe['qtd']  ?? 0), 'valor' => round($nfe['receitaBruta']  ?? 0, 2)],
                'nfce' => ['qtd' => (int)($nfce['qtd'] ?? 0), 'valor' => round($nfce['receitaBruta'] ?? 0, 2)],
                'sat'  => ['qtd' => (int)($sat['qtd']  ?? 0), 'valor' => round($sat['receitaBruta']  ?? 0, 2)],
            ],
        ];
    }

    // ── Receita por atividade (para PGDAS-D) ────────────────────────────────

    private function porAtividade($pa) {
        $stmt = $this->conn->prepare(
            "SELECT cfop, COALESCE(SUM(vlOpr), 0) AS vlOpr,
                    COALESCE(SUM(vlBcIcmsSt), 0) AS vlBcIcmsSt,
                    COALESCE(SUM(vlIcmsSt), 0) AS vlIcmsSt
             FROM {$this->banco}.tbC190
             WHERE pa = :pa AND LEFT(cfop, 1) IN ('5','6','7')
             GROUP BY cfop"
        );
        $stmt->execute([':pa' => $pa]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grupos = [
            'comercio'   => 0.0,
            'industria'  => 0.0,
            'servicos'   => 0.0,
            'transporte' => 0.0,
            'exportacao' => 0.0,
            'st'         => 0.0,
            'outros'     => 0.0,
        ];

        foreach ($rows as $row) {
            $cat = $this->categorizarCfop((int)$row['cfop']);
            $grupos[$cat] += (float)$row['vlOpr'];
        }

        return array_map(fn($v) => round($v, 2), $grupos);
    }

    // ── Detalhe por CFOP ─────────────────────────────────────────────────────

    private function porCfop($pa) {
        $stmt = $this->conn->prepare(
            "SELECT cfop,
                    COALESCE(SUM(vlOpr),      0) AS vlOpr,
                    COALESCE(SUM(vlBcIcms),   0) AS vlBcIcms,
                    COALESCE(SUM(vlIcms),     0) AS vlIcms,
                    COALESCE(SUM(vlBcIcmsSt), 0) AS vlBcIcmsSt,
                    COALESCE(SUM(vlIcmsSt),   0) AS vlIcmsSt,
                    COALESCE(SUM(vlIpi),      0) AS vlIpi
             FROM {$this->banco}.tbC190
             WHERE pa = :pa AND LEFT(cfop, 1) IN ('5','6','7')
             GROUP BY cfop
             ORDER BY cfop"
        );
        $stmt->execute([':pa' => $pa]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(function($r) {
            return [
                'cfop'       => $r['cfop'],
                'atividade'  => $this->labelAtividade($this->categorizarCfop((int)$r['cfop'])),
                'vlOpr'      => round($r['vlOpr'],      2),
                'vlBcIcms'   => round($r['vlBcIcms'],   2),
                'vlIcms'     => round($r['vlIcms'],     2),
                'vlBcIcmsSt' => round($r['vlBcIcmsSt'], 2),
                'vlIcmsSt'   => round($r['vlIcmsSt'],   2),
                'vlIpi'      => round($r['vlIpi'],      2),
            ];
        }, $rows);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function categorizarCfop(int $cfop): string {
        $primeiro = intdiv($cfop, 1000);
        $terceiro  = intdiv($cfop % 1000, 100);
        $ultimos3  = $cfop % 1000;

        if ($primeiro === 7)                              return 'exportacao';
        if ($terceiro === 4)                              return 'st';
        if ($ultimos3 >= 351 && $ultimos3 <= 360)        return 'transporte';
        if ($terceiro === 3)                              return 'servicos';
        if ($terceiro === 2)                              return 'industria';
        if (in_array($terceiro, [1, 5, 6, 8, 9, 0], true)) return 'comercio';
        return 'outros';
    }

    private function labelAtividade(string $cat): string {
        return [
            'comercio'   => 'Comércio',
            'industria'  => 'Indústria',
            'servicos'   => 'Serviços',
            'transporte' => 'Transporte',
            'exportacao' => 'Exportação',
            'st'         => 'ST (Substituição Tributária)',
            'outros'     => 'Outros',
        ][$cat] ?? $cat;
    }

    // ── Payload para a API SERPRO PGDAS-D ───────────────────────────────────

    /**
     * Formata os dados do período no layout esperado pela API SERPRO PGDAS-D.
     *
     * Verifique os nomes exatos dos campos na documentação da API:
     * https://apihub.serpro.gov.br  →  pgdas-d  →  POST /transmissao
     */
    public function formatarParaSerpro(string $pa): array {
        $dados   = $this->exportar($pa);
        $totais  = $dados['totais'];
        $ativ    = $dados['porAtividade'];
        $empresa = $dados['empresa'];

        $cnpj     = preg_replace('/\D/', '', $empresa['cnpj'] ?? '');
        $paSerpro = substr($pa, 4, 2) . substr($pa, 0, 4); // YYYYMM → MMAAAA

        return [
            // Identificação
            'nrCnpj'      => $cnpj,
            'paDeclaracao' => $paSerpro,

            // Receita bruta total do período
            'vlReceitaBrutaTotal' => $totais['receitaBrutaTotal'],

            // Receita por atividade (base: CFOP)
            'vlReceitaBrutaComercio'    => $ativ['comercio'],
            'vlReceitaBrutaIndustria'   => $ativ['industria'],
            'vlReceitaBrutaServicos'    => $ativ['servicos'],
            'vlReceitaBrutaTransporte'  => $ativ['transporte'],
            'vlReceitaBrutaExportacao'  => $ativ['exportacao'],

            // Deduções
            'vlReceitaExportacao' => $totais['receitaExportacao'],
            'vlReceitaST'         => $totais['receitaSt'],
        ];
    }

    // ── Geração de CSV ───────────────────────────────────────────────────────

    public function gerarCsv($pa) {
        $dados   = $this->exportar($pa);
        $totais  = $dados['totais'];
        $ativ    = $dados['porAtividade'];
        $empresa = $dados['empresa'];

        $linhas = [];

        $linhas[] = ['PGDAS-D - Resumo de Receitas para Declaração'];
        $linhas[] = [];
        $linhas[] = ['Empresa', $empresa['nome'] ?? ''];
        $linhas[] = ['CNPJ',    $empresa['cnpj'] ?? ''];
        $linhas[] = ['UF',      $empresa['uf']   ?? ''];
        $linhas[] = ['Período', $pa];
        $linhas[] = ['Competência', $empresa['dtIni'] ?? ''];
        $linhas[] = [];

        $linhas[] = ['=== RECEITA BRUTA ==='];
        $linhas[] = ['Campo', 'Qtd Documentos', 'Valor (R$)'];
        $linhas[] = ['NF-e (Mod. 55)',     $totais['porDocumento']['nfe']['qtd'],  $this->fmt($totais['porDocumento']['nfe']['valor'])];
        $linhas[] = ['NFC-e (Mod. 65)',    $totais['porDocumento']['nfce']['qtd'], $this->fmt($totais['porDocumento']['nfce']['valor'])];
        $linhas[] = ['SAT/CF-e (Mod. 59)', $totais['porDocumento']['sat']['qtd'],  $this->fmt($totais['porDocumento']['sat']['valor'])];
        $linhas[] = ['Devoluções/Cancelamentos', $totais['qtdDevolucoes'], $this->fmt($totais['vlDevolucao'])];
        $linhas[] = ['Descontos Concedidos', '', $this->fmt($totais['descontosTotal'])];
        $linhas[] = [];

        $linhas[] = ['=== PARA PREENCHIMENTO DO PGDAS-D ==='];
        $linhas[] = ['Campo', 'Valor (R$)'];
        $linhas[] = ['Receita Bruta do Período (RBP)',              $this->fmt($totais['receitaBrutaTotal'])];
        $linhas[] = ['(-) Receita decorrente de Exportação',        $this->fmt($totais['receitaExportacao'])];
        $linhas[] = ['(-) Receita com ST (retido anteriormente)',   $this->fmt($totais['receitaSt'])];
        $linhas[] = [];

        $linhas[] = ['=== POR ATIVIDADE (baseado em CFOP) ==='];
        $linhas[] = ['Atividade', 'Valor (R$)'];
        $linhas[] = ['Comércio',              $this->fmt($ativ['comercio'])];
        $linhas[] = ['Indústria',             $this->fmt($ativ['industria'])];
        $linhas[] = ['Serviços',              $this->fmt($ativ['servicos'])];
        $linhas[] = ['Transporte',            $this->fmt($ativ['transporte'])];
        $linhas[] = ['Exportação',            $this->fmt($ativ['exportacao'])];
        $linhas[] = ['ST (Substituição Trib.)',$this->fmt($ativ['st'])];
        $linhas[] = ['Outros',                $this->fmt($ativ['outros'])];
        $linhas[] = [];

        $linhas[] = ['=== IMPOSTOS DESTACADOS NAS NF-e ==='];
        $linhas[] = ['Imposto', 'Valor (R$)'];
        $linhas[] = ['ICMS-ST destacado', $this->fmt($totais['vlIcmsSt'])];
        $linhas[] = ['PIS',               $this->fmt($totais['vlPis'])];
        $linhas[] = ['COFINS',            $this->fmt($totais['vlCofins'])];
        $linhas[] = ['IPI',               $this->fmt($totais['vlIpi'])];
        $linhas[] = [];

        $linhas[] = ['=== DETALHE POR CFOP ==='];
        $linhas[] = ['CFOP', 'Atividade', 'Vl. Operação', 'BC ICMS', 'ICMS', 'BC ICMS-ST', 'ICMS-ST', 'IPI'];
        foreach ($dados['porCfop'] as $row) {
            $linhas[] = [
                $row['cfop'],
                $row['atividade'],
                $this->fmt($row['vlOpr']),
                $this->fmt($row['vlBcIcms']),
                $this->fmt($row['vlIcms']),
                $this->fmt($row['vlBcIcmsSt']),
                $this->fmt($row['vlIcmsSt']),
                $this->fmt($row['vlIpi']),
            ];
        }

        $csv = "\xEF\xBB\xBF"; // BOM UTF-8 para Excel
        foreach ($linhas as $linha) {
            $csv .= implode(';', array_map(
                fn($c) => '"' . str_replace('"', '""', (string)$c) . '"',
                $linha
            )) . "\r\n";
        }
        return $csv;
    }

    private function fmt(float $val): string {
        return number_format($val, 2, ',', '.');
    }
}
