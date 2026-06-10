<?php

class importarSped {
    private $conn;
    private $banco;
    private $cnpjEmpresa;
    private $batchSize = 300;
    private $buffer = [];
    private $paAtual = '';
    private $chvC100 = '';
    private $chvC350 = '';
    private $chvC500 = '';
    private $chvC800 = '';
    private $chvD100 = '';
    private $chvD500 = '';
    private $chvD600 = '';

    public function __construct($conn, $empresaId, $cnpjEmpresa) {
        $this->conn = $conn;
        $this->banco = "aju" . $empresaId;
        $this->cnpjEmpresa = $cnpjEmpresa;
        $this->inicializarBanco();
    }

    private function inicializarBanco() {
        $this->conn->exec("CREATE DATABASE IF NOT EXISTS {$this->banco}"); 
    }

    public function criarTabelas() {
        $tabelas = [
            'tb0000' => "id0000 int(11) NOT NULL AUTO_INCREMENT, codVer varchar(3), codFin varchar(1), dtIni date, dtFin date, nome varchar(100), cnpj varchar(14), cpf varchar(11), uf varchar(2), ie varchar(14), codMun varchar(7), im varchar(100), suframa varchar(9), indPerfil varchar(1), indAtiv varchar(1), PRIMARY KEY (id0000)",
            'tb0150' => "id0150 int(11) NOT NULL AUTO_INCREMENT, codPart varchar(60), nome varchar(100), codPais int, cnpj varchar(14), cpf varchar(11), ie varchar(14), codMun int, suframa varchar(9), end varchar(60), num varchar(10), compl varchar(60), bairro varchar(60), PRIMARY KEY (id0150), KEY idxCnpj (cnpj)",
            'tb0190' => "id0190 int(11) NOT NULL AUTO_INCREMENT, unid varchar(6), descr varchar(100), PRIMARY KEY (id0190), KEY idxUnid (unid)",
            'tb0200' => "id0200 int(11) NOT NULL AUTO_INCREMENT, codItem varchar(60), descrItem varchar(250), codBarra varchar(20), codAntItem varchar(60), unidInv varchar(6), tipoItem varchar(2), codNcm varchar(8), exIpi varchar(3), codGen varchar(2), codLst varchar(4), aliqIcms decimal(12,2), cest varchar(7), PRIMARY KEY (id0200), KEY idxCod (codItem)",
            'tb0400' => "id0400 int(11) NOT NULL AUTO_INCREMENT, codNat varchar(10), descrNat varchar(250), PRIMARY KEY (id0400), KEY idxCodNat (codNat)",
            'tb0500' => "id0500 int(11) NOT NULL AUTO_INCREMENT, dtAlt date, codNatCc varchar(2), indCta varchar(1), nivel int, codCta varchar(60), nomeCta varchar(100), PRIMARY KEY (id0500), KEY idxCodCta (codCta)",
            'tb0600' => "id0600 int(11) NOT NULL AUTO_INCREMENT, dtAlt date, codCcus varchar(60), ccus varchar(100), PRIMARY KEY (id0600), KEY idxCodCcus (codCcus)",
            'tbC100' => "idC100 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), indOper varchar(1), indEmit varchar(1), codPart varchar(60), codMod varchar(2), codSit varchar(2), ser varchar(3), numDoc varchar(9), chvNfe varchar(44), dtDoc date, dtES date, vlDoc decimal(12,2), indPgto varchar(1), vlDesc decimal(12,2), vlAbatNt decimal(12,2), vlMerc decimal(12,2), indFrt varchar(1), vlFrt decimal(12,2), vlSeg decimal(12,2), vlOutDa decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsSt decimal(12,2), vlIcmsSt decimal(12,2), vlIpi decimal(12,2), vlPis decimal(12,2), vlCofins decimal(12,2), vlPisSt decimal(12,2), vlCofinsSt decimal(12,2), PRIMARY KEY (idC100), KEY idxPa (pa), KEY idxNumDoc (numDoc), KEY idxChv (chvNfe)",
            'tbC170' => "idC170 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC100 varchar(100), numItem varchar(3), codItem varchar(60), descrCompl varchar(255), qtd decimal(12,3), unid varchar(6), vlItem decimal(12,2), vlDesc decimal(12,2), indMov varchar(1), cstIcms varchar(3), cfop varchar(4), codNat varchar(10), vlBcIcms decimal(12,2), aliqIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsSt decimal(12,2), aliqIcmsSt decimal(12,2), vlIcmsSt decimal(12,2), indApur varchar(1), cstIpi varchar(2), codEnq varchar(3), vlBcIpi decimal(12,2), aliqIpi decimal(12,2), vlIpi decimal(12,2), cstPis varchar(2), vlBcPis decimal(12,2), aliqPisPerc decimal(12,4), qtdBcPis decimal(12,3), aliqPisReais decimal(12,4), vlPis decimal(12,2), cstCofins varchar(2), vlBcCofins decimal(12,2), aliqCofinsPerc decimal(12,4), qtdBcCofins decimal(12,3), aliqCofinsReais decimal(12,4), vlCofins decimal(12,2), codCta varchar(60), PRIMARY KEY (idC170), KEY idxPa (pa), KEY idxNumDoc (chvC100)",
            'tbC176' => "idC176 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC100 varchar(100), codModUltE varchar(2), numDocUltE varchar(9), serUltE varchar(3), dtUltE date, codPartUltE varchar(60), quantUltE decimal(12,3), vlUnitUltE decimal(12,3), vlUnitBcSt decimal(12,3), chaveNfeUltE varchar(44), numItemUltE varchar(3), vlUnitBcIcmsUltE decimal(12,2), aliqIcmsUltE decimal(12,2), vlUnitLimiteBcIcmsUltE decimal(12,2), vlUnitIcmsUltE decimal(12,3), aliqStUltE decimal(12,2), vlUnitRes decimal(12,3), codRespRet varchar(1), codMotRes varchar(1), chaveNfeRet varchar(44), codPartNfeRet varchar(60), serNfeRet varchar(3), numNfeRet varchar(9), itemNfeRet varchar(3), codDa varchar(1), numDa varchar(60), vlUnitResFcpSt decimal(12,3), PRIMARY KEY (idC176), KEY idxChv (chvC100)",
            'tbC179' => "idC179 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC100 varchar(100), bcStOrigDest decimal(12,2), icmsStRep decimal(12,2), icmsStCompl decimal(12,2), bcRet decimal(12,2), icmsRet decimal(12,2), PRIMARY KEY (idC179), KEY idxChv (chvC100)",
            'tbC190' => "idC190 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC100 varchar(100), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsSt decimal(12,2), vlIcmsSt decimal(12,2), vlRedBc decimal(12,2), vlIpi decimal(12,2), codObs varchar(4), PRIMARY KEY (idC190), KEY idxPa (pa, cstIcms, cfop, aliqIcms), KEY idxC170 (chvC100, cstIcms, cfop, aliqIcms), KEY idxC100 (chvC100)",
            'tbC197' => "idC197 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC100 varchar(100), codAj varchar(10), descrComplAj varchar(250), codItem varchar(60), vlBcIcms decimal(12,2), aliqIcms decimal(12,2), vlIcms decimal(12,2), vlOutros decimal(12,2), PRIMARY KEY (idC197), KEY idxChv (chvC100)",
            'tbC300' => "idC300 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codMod varchar(2), ser varchar(4), sub varchar(3), numDocIni varchar(6), numDocFin varchar(6), dtDoc date, vlDoc decimal(12,2), vlPis decimal(12,2), vlCofins decimal(12,2), codCta varchar(60), PRIMARY KEY (idC300), KEY idxPa (pa)",
            'tbC310' => "idC310 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), numDocCanc varchar(6), PRIMARY KEY (idC310), KEY idxPa (pa)",
            'tbC320' => "idC320 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlRedBc decimal(12,2), codObs varchar(6), PRIMARY KEY (idC320), KEY idxPa (pa)",
            'tbC321' => "idC321 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codItem varchar(60), qtd decimal(12,3), unid varchar(6), vlItem decimal(12,2), vlDesc decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlPis decimal(12,2), vlCofins decimal(12,2), PRIMARY KEY (idC321), KEY idxPa (pa)",
            'tbC350' => "idC350 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC350 varchar(100), ser varchar(3), subSer varchar(3), numDoc varchar(6), dtDoc date, cnpjCpf varchar(14), vlMerc decimal(12,2), vlDoc decimal(12,2), vlDesc decimal(12,2), vlPis decimal(12,2), vlCofins decimal(12,2), codCta varchar(60), PRIMARY KEY (idC350), KEY idxPa (pa), KEY idxChv (chvC350)",
            'tbC370' => "idC370 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC350 varchar(100), numItem varchar(3), codItem varchar(60), qtd decimal(12,3), unid varchar(6), vlItem decimal(12,2), vlDesc decimal(12,2), PRIMARY KEY (idC370), KEY idxChv (chvC350)",
            'tbC390' => "idC390 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC350 varchar(100), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlRedBc decimal(12,2), codObs varchar(6), PRIMARY KEY (idC390), KEY idxChv (chvC350)",
            'tbC500' => "idC500 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC500 varchar(100), indOper varchar(1), indEmit varchar(1), codPart varchar(60), codMod varchar(2), codSit varchar(2), ser varchar(4), sub varchar(3), codCons varchar(2), numDoc varchar(9), dtDoc date, dtES date, vlDoc decimal(12,2), vlDesc decimal(12,2), vlForn decimal(12,2), vlServNt decimal(12,2), vlTerc decimal(12,2), vlDa decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsSt decimal(12,2), vlIcmsSt decimal(12,2), codInf varchar(6), vlPis decimal(12,2), vlCofins decimal(12,2), tpLigacao varchar(1), codGrupoTensao varchar(2), chvDoce varchar(44), PRIMARY KEY (idC500), KEY idxPa (pa), KEY idxChv (chvC500)",
            'tbC510' => "idC510 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC500 varchar(100), numItem varchar(3), codItem varchar(60), codClass varchar(4), qtd decimal(12,3), unid varchar(6), vlItem decimal(12,2), vlDesc decimal(12,2), cstIcms varchar(3), cfop varchar(4), vlBcIcms decimal(12,2), aliqIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsSt decimal(12,2), aliqSt decimal(12,2), vlIcmsSt decimal(12,2), indRec varchar(1), codPart varchar(60), vlPis decimal(12,2), vlCofins decimal(12,2), codCta varchar(60), PRIMARY KEY (idC510), KEY idxChv (chvC500)",
            'tbC590' => "idC590 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC500 varchar(100), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlRedBc decimal(12,2), codObs varchar(6), PRIMARY KEY (idC590), KEY idxChv (chvC500)",
            'tbC800' => "idC800 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC800 varchar(100), codMod varchar(2), codSit varchar(2), numCfe varchar(6), dtDoc date, vlCfe decimal(12,2), vlPis decimal(12,2), vlCofins decimal(12,2), cnpjCpf varchar(14), nrSat varchar(9), chvCfe varchar(44), vlDesc decimal(12,2), vlMerc decimal(12,2), vlOutDa decimal(12,2), vlIcms decimal(12,2), vlPisSt decimal(12,2), vlCofinsSt decimal(12,2), PRIMARY KEY (idC800), KEY idxPa (pa), KEY idxChv (chvC800)",
            'tbC850' => "idC850 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC800 varchar(100), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), codObs varchar(6), PRIMARY KEY (idC850), KEY idxChv (chvC800)",
            'tbC860' => "idC860 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC800 varchar(100), codMod varchar(2), nrSat varchar(9), dtDoc date, docIni varchar(6), docFim varchar(6), PRIMARY KEY (idC860), KEY idxChv (chvC800)",
            'tbC890' => "idC890 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC800 varchar(100), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), codObs varchar(6), PRIMARY KEY (idC890), KEY idxChv (chvC800)",
            'tbD100' => "idD100 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD100 varchar(100), indOper varchar(1), indEmit varchar(1), codPart varchar(60), codMod varchar(2), codSit varchar(2), ser varchar(4), sub varchar(3), numDoc varchar(9), chvCte varchar(44), dtDoc date, dtES date, vlDoc decimal(12,2), vlDesc decimal(12,2), indFrt varchar(1), vlServ decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlNt decimal(12,2), codInf varchar(6), codCta varchar(60), codMunOrig varchar(7), codMunDest varchar(7), PRIMARY KEY (idD100), KEY idxPa (pa), KEY idxChv (chvD100)",
            'tbD110' => "idD110 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD100 varchar(100), numItem varchar(3), codItem varchar(60), vlServ decimal(12,2), vlOut decimal(12,2), PRIMARY KEY (idD110), KEY idxChv (chvD100)",
            'tbD190' => "idD190 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD100 varchar(100), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlRedBc decimal(12,2), codObs varchar(6), PRIMARY KEY (idD190), KEY idxChv (chvD100)",
            'tbD500' => "idD500 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD500 varchar(100), indOper varchar(1), indEmit varchar(1), codPart varchar(60), codMod varchar(2), codSit varchar(2), ser varchar(4), sub varchar(3), numDoc varchar(9), dtDoc date, dtES date, vlDoc decimal(12,2), vlDesc decimal(12,2), vlServ decimal(12,2), vlServNt decimal(12,2), vlTerc decimal(12,2), vlDa decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), codInf varchar(6), vlPis decimal(12,2), vlCofins decimal(12,2), codCta varchar(60), tpAssinante varchar(1), PRIMARY KEY (idD500), KEY idxPa (pa), KEY idxChv (chvD500)",
            'tbD510' => "idD510 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD500 varchar(100), numItem varchar(3), codItem varchar(60), codClass varchar(4), qtd decimal(12,3), unid varchar(6), vlItem decimal(12,2), vlDesc decimal(12,2), cstIcms varchar(3), cfop varchar(4), vlBcIcms decimal(12,2), aliqIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsSt decimal(12,2), vlIcmsSt decimal(12,2), indRec varchar(1), codPart varchar(60), vlPis decimal(12,2), vlCofins decimal(12,2), codCta varchar(60), PRIMARY KEY (idD510), KEY idxChv (chvD500)",
            'tbD590' => "idD590 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD500 varchar(100), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsUf decimal(12,2), vlIcmsUf decimal(12,2), vlRedBc decimal(12,2), codObs varchar(6), PRIMARY KEY (idD590), KEY idxChv (chvD500)",
            'tbD600' => "idD600 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD600 varchar(100), codMod varchar(2), codMun varchar(7), ser varchar(4), sub varchar(3), codCons varchar(2), qtdCons int, dtDoc date, vlDoc decimal(12,2), vlDesc decimal(12,2), vlServ decimal(12,2), vlServNt decimal(12,2), vlTerc decimal(12,2), vlDa decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlPis decimal(12,2), vlCofins decimal(12,2), PRIMARY KEY (idD600), KEY idxPa (pa), KEY idxChv (chvD600)",
            'tbD610' => "idD610 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD600 varchar(100), codClass varchar(4), codItem varchar(60), qtd decimal(12,3), unid varchar(6), vlItem decimal(12,2), vlDesc decimal(12,2), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsUf decimal(12,2), vlIcmsUf decimal(12,2), vlRedBc decimal(12,2), vlPis decimal(12,2), vlCofins decimal(12,2), codCta varchar(60), PRIMARY KEY (idD610), KEY idxChv (chvD600)",
            'tbD690' => "idD690 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvD600 varchar(100), cstIcms varchar(3), cfop varchar(4), aliqIcms decimal(5,2), vlOpr decimal(12,2), vlBcIcms decimal(12,2), vlIcms decimal(12,2), vlBcIcmsUf decimal(12,2), vlIcmsUf decimal(12,2), vlRedBc decimal(12,2), codObs varchar(6), PRIMARY KEY (idD690), KEY idxChv (chvD600)",
            'tbE110' => "idE110 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), vlTotDebitos decimal(12,2), vlAjDebitos decimal(12,2), vlTotAjDebitos decimal(12,2), vlEstornosCred decimal(12,2), vlTotCreditos decimal(12,2), vlAjCreditos decimal(12,2), vlTotAjCreditos decimal(12,2), vlEstornosDeb decimal(12,2), vlSldCredorAnt decimal(12,2), vlSldApurado decimal(12,2), vlTotDed decimal(12,2), vlIcmsRecolher decimal(12,2), vlSldCredorTransportar decimal(12,2), debEsp decimal(12,2), PRIMARY KEY (idE110), KEY idxPa (pa)",
            'tbE111' => "idE111 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codAjuApur varchar(8), descrComplAj text, vlAjuApur decimal(12,2), PRIMARY KEY (idE111), KEY idxPa (pa)",
            'tbE113' => "idE113 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codAjuApur varchar(8), codPart varchar(60), codMod varchar(2), ser varchar(4), sub varchar(3), numDoc varchar(9), dtDoc date, codItem varchar(60), vlAjItem decimal(12,2), chvDoce varchar(44), PRIMARY KEY (idE113), KEY idxPa (pa)",
            'tbE210' => "idE210 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), indMovSt varchar(1), vlSldCredAntSt decimal(12,2), vlDevolSt decimal(12,2), vlRessarcSt decimal(12,2), vlOutCredSt decimal(12,2), vlAjCreditosSt decimal(12,2), vlRetencaoSt decimal(12,2), vlOutDebSt decimal(12,2), vlAjDebitosSt decimal(12,2), vlSldDevAntSt decimal(12,2), vlDeducoesSt decimal(12,2), vlIcmsRecolSt decimal(12,2), vlSldCredStTran decimal(12,2), debEspSt decimal(12,2), PRIMARY KEY (idE210), KEY idxPa (pa)",
            'tbE220' => "idE220 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codAjApur varchar(8), descrComplAj text, vlAjApur decimal(12,2), PRIMARY KEY (idE220), KEY idxPa (pa)",
            'tbE230' => "idE230 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), numDa varchar(60), numProc varchar(15), indProc varchar(1), proc text, txtCompl text, PRIMARY KEY (idE230), KEY idxPa (pa)",
            'tbE240' => "idE240 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codPart varchar(60), codMod varchar(2), ser varchar(4), sub varchar(3), numDoc varchar(9), dtDoc date, codItem varchar(60), vlAjItem decimal(12,2), PRIMARY KEY (idE240), KEY idxPa (pa)",
            'tbE250' => "idE250 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codOr varchar(3), vlOr decimal(12,2), dtVcto date, codRec varchar(60), numProc varchar(15), indProc varchar(1), proc text, txtCompl text, mesRef varchar(6), PRIMARY KEY (idE250), KEY idxPa (pa)",
            'tbE510' => "idE510 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), cfop varchar(4), cstIpi varchar(2), vlContIpi decimal(12,2), vlBcIpi decimal(12,2), vlIpi decimal(12,2), PRIMARY KEY (idE510), KEY idxPa (pa)",
            'tbE520' => "idE520 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), vlSdAntIpi decimal(12,2), vlDebIpi decimal(12,2), vlCredIpi decimal(12,2), vlOdIpi decimal(12,2), vlOcIpi decimal(12,2), vlScIpi decimal(12,2), vlSdIpi decimal(12,2), PRIMARY KEY (idE520), KEY idxPa (pa)",
            'tbE530' => "idE530 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), indAj varchar(1), vlAj decimal(12,2), codAj varchar(3), indDoc varchar(1), numDoc varchar(60), descrAj text, PRIMARY KEY (idE530), KEY idxPa (pa)",
            'tbH010' => "idH010 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codItem varchar(60), unid varchar(6), qtd decimal(12,3), vlUnit decimal(12,6), vlItem decimal(12,2), indProp varchar(1), codPart varchar(60), txtCompl text, codCta varchar(60), PRIMARY KEY (idH010), KEY idxPa (pa)",
            'tbH020' => "idH020 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), cstIcms varchar(3), bcIcms decimal(12,2), vlIcms decimal(12,2), PRIMARY KEY (idH020), KEY idxPa (pa)",
            'tb0205' => "id0205 int(11) NOT NULL AUTO_INCREMENT, descrAntItem varchar(250), dtIni date, dtFim date, codAntItem varchar(60), PRIMARY KEY (id0205)",
            'tbC110' => "idC110 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC100 varchar(100), codInf varchar(6), txtCompl text, PRIMARY KEY (idC110), KEY idxChv (chvC100)",
            'tbC195' => "idC195 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), chvC100 varchar(100), codObs varchar(6), txtCompl text, PRIMARY KEY (idC195), KEY idxChv (chvC100)",
            'tbE115' => "idE115 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codInfAdic varchar(8), vlInfAdic decimal(12,2), descrComplAj text, PRIMARY KEY (idE115), KEY idxPa (pa)",
            'tbE116' => "idE116 int(11) NOT NULL AUTO_INCREMENT, pa varchar(6), codOr varchar(3), vlOr decimal(12,2), dtVcto date, codRec varchar(60), numProc varchar(15), indProc varchar(1), proc text, txtCompl text, mesRef varchar(6), PRIMARY KEY (idE116), KEY idxPa (pa)"
        ];

        foreach ($tabelas as $tabela => $campos) {
            $this->conn->exec("CREATE TABLE IF NOT EXISTS {$this->banco}.{$tabela} ({$campos}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function formatarData($data) {
        if (!isset($data) || trim((string)$data) === '') return null;
        $data = trim((string)$data);
        if (strlen($data) !== 8 || !ctype_digit($data)) return null;
        $ano = substr($data, 4, 4);
        $mes = substr($data, 2, 2);
        $dia = substr($data, 0, 2);
        if (!checkdate((int)$mes, (int)$dia, (int)$ano)) return null;
        return "$ano-$mes-$dia";
    }

    private function formatarValor($valor) {
        if (!isset($valor) || trim((string)$valor) === '') return null;
        $valor = str_replace(',', '.', trim((string)$valor));
        return is_numeric($valor) ? (float)$valor : null;
    }

    private function validarCamposObrigatorios($campos, $camposObrigatorios) {
        foreach ($camposObrigatorios as $indice) {
            if (!isset($campos[$indice]) || trim((string)$campos[$indice]) === '') {
                return false;
            }
        }
        return true;
    }

    private function validarRegistro($row, $reg) {
        // Definir campos obrigatórios por tipo de registro
        $camposObrigatorios = [
            '0000' => [0], // pa
            'C100' => [0, 1, 7], // pa, indOper, numDoc
            'C170' => [0, 1, 2, 3], // pa, numDoc, numItem, codItem
            'C350' => [0, 1, 4], // pa, chvC350, numDoc
            'C500' => [0, 1, 2, 10], // pa, chvC500, indOper, numDoc
            'C800' => [0, 1, 4], // pa, chvC800, numCfe
            'D100' => [0, 1, 2, 9], // pa, chvD100, indOper, numDoc
            'D500' => [0, 1, 2, 9], // pa, chvD500, indOper, numDoc
            'D600' => [0, 1, 2, 7], // pa, chvD600, codMod, qtdCons
        ];

        if (!isset($camposObrigatorios[$reg])) return true;

        foreach ($camposObrigatorios[$reg] as $indice) {
            if (!isset($row[$indice]) || empty($row[$indice]) || trim($row[$indice]) === '') {
                return false;
            }
        }
        return true;
    }

    public function processarArquivo($caminho) {
        $handle = fopen($caminho, "r");
        if (!$handle) return;

        while (($linha = fgets($handle)) !== false) {
            $campos = explode('|', trim($linha));
            if (count($campos) < 2) continue;

            $reg = $campos[1];

            switch ($reg) {
                case '0000':
                    if (!$this->validarCamposObrigatorios($campos, [4])) break;
                    $this->paAtual = substr($campos[4], 2, 2) . substr($campos[4], 4, 4);
                    $this->buffer['0000'][] = [
                        $campos[2], $campos[3], $this->formatarData($campos[4]), $this->formatarData($campos[5]),
                        $campos[6], $campos[7], $campos[8], $campos[9], $campos[10], $campos[11], $campos[12],
                        $campos[13], $campos[14], $campos[15]
                    ];
                    break;

                case '0150':
                    if (!$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['0150'][] = [
                        $campos[2], $campos[3], $campos[4], $campos[5], $campos[6], $campos[7],
                        $campos[8], $campos[9], $campos[10], $campos[11], $campos[12], $campos[13]
                    ];
                    break;

                case '0190':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['0190'][] = [$campos[2], $campos[3]];
                    break;

                case '0200':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['0200'][] = [
                        $campos[2], $campos[3], $campos[4], $campos[5], $campos[6], $campos[7],
                        $campos[8], $campos[9], $campos[10], $campos[11], $this->formatarValor($campos[12]), $campos[13]
                    ];
                    break;

                case '0400':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['0400'][] = [$campos[2], $campos[3]];
                    break;

                case '0500':
                    if (!$this->validarCamposObrigatorios($campos, [6])) break;
                    $this->buffer['0500'][] = [
                        $this->formatarData($campos[2]), $campos[3], $campos[4], $campos[5], $campos[6], $campos[7]
                    ];
                    break;

                case '0600':
                    if (!$this->validarCamposObrigatorios($campos, [3])) break;
                    $this->buffer['0600'][] = [$this->formatarData($campos[2]), $campos[3], $campos[4]];
                    break;

                case 'C100':
                    if (!$this->validarCamposObrigatorios($campos, [2, 8])) break;
                    $this->chvC100 = $campos[2] . $campos[8] . $campos[9];
                    $this->buffer['C100'][] = [
                        $this->paAtual, $campos[2], $campos[3], $campos[4], $campos[5], $campos[6],
                        $campos[7], $campos[8], $campos[9], $this->formatarData($campos[10]),
                        $this->formatarData($campos[11]), $this->formatarValor($campos[12]),
                        $campos[13], $this->formatarValor($campos[14]), $this->formatarValor($campos[15]),
                        $this->formatarValor($campos[16]), $campos[17], $this->formatarValor($campos[18]),
                        $this->formatarValor($campos[19]), $this->formatarValor($campos[20]),
                        $this->formatarValor($campos[21]), $this->formatarValor($campos[22]),
                        $this->formatarValor($campos[23]), $this->formatarValor($campos[24]),
                        $this->formatarValor($campos[25]), $this->formatarValor($campos[26]),
                        $this->formatarValor($campos[27]), $this->formatarValor($campos[28]),
                        $this->formatarValor($campos[29])
                    ];
                    break;

                case 'C170':
                    if (empty($this->chvC100) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C170'][] = [
                        $this->paAtual, $this->chvC100, $campos[2], $campos[3], $campos[4],
                        $this->formatarValor($campos[5]), $campos[6], $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $campos[9], $campos[10], $campos[11],
                        $campos[12], $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $this->formatarValor($campos[15]), $this->formatarValor($campos[16]),
                        $this->formatarValor($campos[17]), $this->formatarValor($campos[18]),
                        $campos[19], $campos[20], $campos[21], $this->formatarValor($campos[22]),
                        $this->formatarValor($campos[23]), $this->formatarValor($campos[24]),
                        $campos[25], $this->formatarValor($campos[26]), $this->formatarValor($campos[27]),
                        $this->formatarValor($campos[28]), $this->formatarValor($campos[29]),
                        $this->formatarValor($campos[30]), $campos[31], $this->formatarValor($campos[32]),
                        $this->formatarValor($campos[33]), $this->formatarValor($campos[34]),
                        $this->formatarValor($campos[35]), $this->formatarValor($campos[36]), $campos[37]
                    ];
                    break;

                case 'C176':
                    if (empty($this->chvC100) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C176'][] = [
                        $this->paAtual, $this->chvC100, $campos[2], $campos[3], $campos[4],
                        $this->formatarData($campos[5]), $campos[6], $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $this->formatarValor($campos[9]),
                        $campos[10], $campos[11], $this->formatarValor($campos[12]),
                        $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $this->formatarValor($campos[15]), $this->formatarValor($campos[16]),
                        $this->formatarValor($campos[17]), $campos[18], $campos[19], $campos[20],
                        $campos[21], $campos[22], $campos[23], $campos[24], $campos[25],
                        $campos[26], $this->formatarValor($campos[27])
                    ];
                    break;

                case 'C179':
                    if (empty($this->chvC100) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C179'][] = [
                        $this->paAtual, $this->chvC100, $this->formatarValor($campos[2]),
                        $this->formatarValor($campos[3]), $this->formatarValor($campos[4]),
                        $this->formatarValor($campos[5]), $this->formatarValor($campos[6])
                    ];
                    break;

                case 'C190':
                    if (empty($this->chvC100) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C190'][] = [
                        $this->paAtual, $this->chvC100, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $this->formatarValor($campos[9]),
                        $this->formatarValor($campos[10]), $this->formatarValor($campos[11]), $campos[12]
                    ];
                    break;

                case 'C197':
                    if (empty($this->chvC100) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C197'][] = [
                        $this->paAtual, $this->chvC100, $campos[2], $campos[3], $campos[4],
                        $this->formatarValor($campos[5]), $this->formatarValor($campos[6]),
                        $this->formatarValor($campos[7]), $this->formatarValor($campos[8])
                    ];
                    break;

                case '0205':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['0205'][] = [
                        $campos[2], $this->formatarData($campos[3]),
                        $this->formatarData($campos[4]), $campos[5] ?? ''
                    ];
                    break;

                case 'C110':
                    if (empty($this->chvC100) || !$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['C110'][] = [
                        $this->paAtual, $this->chvC100, $campos[2], $campos[3] ?? ''
                    ];
                    break;

                case 'C195':
                    if (empty($this->chvC100) || !$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['C195'][] = [
                        $this->paAtual, $this->chvC100, $campos[2], $campos[3] ?? ''
                    ];
                    break;

                case 'C300':
                    if (!$this->validarCamposObrigatorios($campos, [2, 5, 6])) break;
                    $this->buffer['C300'][] = [
                        $this->paAtual, $campos[2], $campos[3], $campos[4], $campos[5], $campos[6],
                        $this->formatarData($campos[7]), $this->formatarValor($campos[8]),
                        $this->formatarValor($campos[9]), $this->formatarValor($campos[10]), $campos[11]
                    ];
                    break;

                case 'C310':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['C310'][] = [$this->paAtual, $campos[2]];
                    break;

                case 'C320':
                    if (!$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C320'][] = [
                        $this->paAtual, $campos[2], $campos[3], $this->formatarValor($campos[4]),
                        $this->formatarValor($campos[5]), $this->formatarValor($campos[6]),
                        $this->formatarValor($campos[7]), $this->formatarValor($campos[8]), $campos[9]
                    ];
                    break;

                case 'C321':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['C321'][] = [
                        $this->paAtual, $campos[2], $this->formatarValor($campos[3]), $campos[4],
                        $this->formatarValor($campos[5]), $this->formatarValor($campos[6]),
                        $this->formatarValor($campos[7]), $this->formatarValor($campos[8]),
                        $this->formatarValor($campos[9]), $this->formatarValor($campos[10])
                    ];
                    break;

                case 'C350':
                    if (!$this->validarCamposObrigatorios($campos, [2, 3, 4])) break;
                    $this->chvC350 = $campos[2] . $campos[3] . $campos[4] . $campos[5] . $campos[6];
                    $this->buffer['C350'][] = [
                        $this->paAtual, $this->chvC350, $campos[2], $campos[3], $campos[4],
                        $this->formatarData($campos[5]), $campos[6], $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $this->formatarValor($campos[9]),
                        $this->formatarValor($campos[10]), $this->formatarValor($campos[11]), $campos[12]
                    ];
                    break;

                case 'C370':
                    if (empty($this->chvC350) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C370'][] = [
                        $this->paAtual, $this->chvC350, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $campos[5],
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7])
                    ];
                    break;

                case 'C390':
                    if (empty($this->chvC350) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C390'][] = [
                        $this->paAtual, $this->chvC350, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $campos[9]
                    ];
                    break;

                case 'C500':
                    if (!$this->validarCamposObrigatorios($campos, [2, 10])) break;
                    $this->chvC500 = $campos[2] . $campos[3] . $campos[4] . $campos[7] . $campos[8] . $campos[10] . $campos[11];
                    $this->buffer['C500'][] = [
                        $this->paAtual, $this->chvC500, $campos[2], $campos[3], $campos[4], $campos[5],
                        $campos[6], $campos[7], $campos[8], $campos[9], $campos[10],
                        $this->formatarData($campos[11]), $this->formatarData($campos[12]),
                        $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $this->formatarValor($campos[15]), $this->formatarValor($campos[16]),
                        $this->formatarValor($campos[17]), $this->formatarValor($campos[18]),
                        $this->formatarValor($campos[19]), $this->formatarValor($campos[20]),
                        $this->formatarValor($campos[21]), $this->formatarValor($campos[22]),
                        $campos[23], $this->formatarValor($campos[24]), $this->formatarValor($campos[25]),
                        $campos[26], $campos[27], $campos[28]
                    ];
                    break;

                case 'C510':
                    if (empty($this->chvC500) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C510'][] = [
                        $this->paAtual, $this->chvC500, $campos[2], $campos[3], $campos[4],
                        $this->formatarValor($campos[5]), $campos[6], $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $campos[9], $campos[10],
                        $this->formatarValor($campos[11]), $this->formatarValor($campos[12]),
                                                $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $this->formatarValor($campos[15]), $this->formatarValor($campos[16]),
                        $campos[17], $campos[18], $this->formatarValor($campos[19]),
                        $this->formatarValor($campos[20]), $campos[21]
                    ];
                    break;

                case 'C590':
                    if (empty($this->chvC500) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C590'][] = [
                        $this->paAtual, $this->chvC500, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $campos[9]
                    ];
                    break;

                case 'C800':
                    if (!$this->validarCamposObrigatorios($campos, [3, 4])) break;
                    $this->chvC800 = $campos[3] . $campos[4] . $campos[10] . $campos[5];
                    $this->buffer['C800'][] = [
                        $this->paAtual, $this->chvC800, $campos[2], $campos[3], $campos[4],
                        $this->formatarData($campos[5]), $this->formatarValor($campos[6]),
                        $this->formatarValor($campos[7]), $this->formatarValor($campos[8]),
                        $campos[9], $campos[10], $campos[11], $this->formatarValor($campos[12]),
                        $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $this->formatarValor($campos[15]), $this->formatarValor($campos[16]),
                        $this->formatarValor($campos[17])
                    ];
                    break;

                case 'C850':
                    if (empty($this->chvC800) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C850'][] = [
                        $this->paAtual, $this->chvC800, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]), $campos[8]
                    ];
                    break;

                case 'C860':
                    if (empty($this->chvC800) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C860'][] = [
                        $this->paAtual, $this->chvC800, $campos[2], $campos[3],
                        $this->formatarData($campos[4]), $campos[5], $campos[6]
                    ];
                    break;

                case 'C890':
                    if (empty($this->chvC800) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['C890'][] = [
                        $this->paAtual, $this->chvC800, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]), $campos[8]
                    ];
                    break;

                case 'D100':
                    if (!$this->validarCamposObrigatorios($campos, [2, 9])) break;
                    $this->chvD100 = ($campos[3] == '1') 
                        ? $campos[3] . $campos[9] . $campos[5] . $campos[7] . $campos[8] . $campos[4]
                        : $campos[3] . $campos[9] . $campos[5] . $campos[7] . $campos[8];
                    $this->buffer['D100'][] = [
                        $this->paAtual, $this->chvD100, $campos[2], $campos[3], $campos[4], $campos[5],
                        $campos[6], $campos[7], $campos[8], $campos[9], $campos[10],
                        $this->formatarData($campos[11]), $this->formatarData($campos[12]),
                        $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $campos[15], $this->formatarValor($campos[16]), $this->formatarValor($campos[17]),
                        $this->formatarValor($campos[18]), $this->formatarValor($campos[19]),
                        $campos[20], $campos[21], $campos[22], $campos[23]
                    ];
                    break;

                case 'D110':
                    if (empty($this->chvD100) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['D110'][] = [
                        $this->paAtual, $this->chvD100, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5])
                    ];
                    break;

                case 'D190':
                    if (empty($this->chvD100) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['D190'][] = [
                        $this->paAtual, $this->chvD100, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $campos[9]
                    ];
                    break;

                case 'D500':
                    if (!$this->validarCamposObrigatorios($campos, [2, 10])) break;
                    $this->chvD500 = $campos[2] . $campos[3] . $campos[4] . $campos[7] . $campos[8] . $campos[10] . $campos[11];
                    $this->buffer['D500'][] = [
                        $this->paAtual, $this->chvD500, $campos[2], $campos[3], $campos[4], $campos[5],
                        $campos[6], $campos[7], $campos[8], $campos[9], $campos[10],
                        $this->formatarData($campos[11]), $this->formatarData($campos[12]),
                        $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $this->formatarValor($campos[15]), $this->formatarValor($campos[16]),
                        $this->formatarValor($campos[17]), $this->formatarValor($campos[18]),
                        $this->formatarValor($campos[19]), $this->formatarValor($campos[20]),
                        $campos[21], $this->formatarValor($campos[22]), $this->formatarValor($campos[23]),
                        $campos[24], $campos[25]
                    ];
                    break;

                case 'D510':
                    if (empty($this->chvD500) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['D510'][] = [
                        $this->paAtual, $this->chvD500, $campos[2], $campos[3], $campos[4],
                        $this->formatarValor($campos[5]), $campos[6], $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $campos[9], $campos[10],
                        $this->formatarValor($campos[11]), $this->formatarValor($campos[12]),
                        $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $this->formatarValor($campos[15]), $campos[16], $campos[17],
                        $this->formatarValor($campos[18]), $this->formatarValor($campos[19]), $campos[20]
                    ];
                    break;

                case 'D590':
                    if (empty($this->chvD500) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['D590'][] = [
                        $this->paAtual, $this->chvD500, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $this->formatarValor($campos[9]),
                        $this->formatarValor($campos[10]), $campos[11]
                    ];
                    break;

                case 'D600':
                    if (!$this->validarCamposObrigatorios($campos, [2, 8])) break;
                    $this->chvD600 = $campos[2] . $campos[3] . $campos[4] . $campos[5] . $campos[6] . $campos[8];
                    $this->buffer['D600'][] = [
                        $this->paAtual, $this->chvD600, $campos[2], $campos[3], $campos[4], $campos[5],
                        $campos[6], $campos[7], (int)$campos[8], $this->formatarData($campos[9]),
                        $this->formatarValor($campos[10]), $this->formatarValor($campos[11]),
                        $this->formatarValor($campos[12]), $this->formatarValor($campos[13]),
                        $this->formatarValor($campos[14]), $this->formatarValor($campos[15]),
                        $this->formatarValor($campos[16]), $this->formatarValor($campos[17]),
                        $this->formatarValor($campos[18]), $this->formatarValor($campos[19])
                    ];
                    break;

                case 'D610':
                    if (empty($this->chvD600) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['D610'][] = [
                        $this->paAtual, $this->chvD600, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $campos[5],
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $campos[8], $campos[9], $this->formatarValor($campos[10]),
                        $this->formatarValor($campos[11]), $this->formatarValor($campos[12]),
                        $this->formatarValor($campos[13]), $this->formatarValor($campos[14]),
                        $this->formatarValor($campos[15]), $this->formatarValor($campos[16]),
                        $this->formatarValor($campos[17]), $campos[18]
                    ];
                    break;

                case 'D690':
                    if (empty($this->chvD600) || !$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['D690'][] = [
                        $this->paAtual, $this->chvD600, $campos[2], $campos[3],
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $this->formatarValor($campos[9]),
                        $this->formatarValor($campos[10]), $campos[11]
                    ];
                    break;

                case 'E110':
                    if (!$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['E110'][] = [
                        $this->paAtual, $this->formatarValor($campos[2]), $this->formatarValor($campos[3]),
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $this->formatarValor($campos[9]),
                        $this->formatarValor($campos[10]), $this->formatarValor($campos[11]),
                        $this->formatarValor($campos[12]), $this->formatarValor($campos[13]),
                        $this->formatarValor($campos[14]), $this->formatarValor($campos[15])
                    ];
                    break;

                case 'E111':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E111'][] = [
                        $this->paAtual, $campos[2], $campos[3], $this->formatarValor($campos[4])
                    ];
                    break;

                case 'E113':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E113'][] = [
                        $this->paAtual, $campos[2], $campos[3], $campos[4], $campos[5], $campos[6],
                        $campos[7], $this->formatarData($campos[8]), $campos[9],
                        $this->formatarValor($campos[10]), $campos[11]
                    ];
                    break;

                case 'E210':
                    if (!$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['E210'][] = [
                        $this->paAtual, $campos[2], $this->formatarValor($campos[3]),
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8]), $this->formatarValor($campos[9]),
                        $this->formatarValor($campos[10]), $this->formatarValor($campos[11]),
                        $this->formatarValor($campos[12]), $this->formatarValor($campos[13]),
                        $this->formatarValor($campos[14]), $this->formatarValor($campos[15])
                    ];
                    break;

                case 'E220':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E220'][] = [
                        $this->paAtual, $campos[2], $campos[3], $this->formatarValor($campos[4])
                    ];
                    break;

                case 'E230':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E230'][] = [
                        $this->paAtual, $campos[2], $campos[3], $campos[4], $campos[5], $campos[6]
                    ];
                    break;

                case 'E240':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E240'][] = [
                        $this->paAtual, $campos[2], $campos[3], $campos[4], $campos[5], $campos[6],
                        $this->formatarData($campos[7]), $campos[8], $this->formatarValor($campos[9])
                    ];
                    break;

                case 'E250':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E250'][] = [
                        $this->paAtual, $campos[2], $this->formatarValor($campos[3]),
                        $this->formatarData($campos[4]), $campos[5], $campos[6], $campos[7],
                        $campos[8], $campos[9], $campos[10]
                    ];
                    break;

                case 'E510':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E510'][] = [
                        $this->paAtual, $campos[2], $campos[3], $this->formatarValor($campos[4]),
                        $this->formatarValor($campos[5]), $this->formatarValor($campos[6])
                    ];
                    break;

                case 'E520':
                    if (!$this->validarCamposObrigatorios($campos, [2, 3])) break;
                    $this->buffer['E520'][] = [
                        $this->paAtual, $this->formatarValor($campos[2]), $this->formatarValor($campos[3]),
                        $this->formatarValor($campos[4]), $this->formatarValor($campos[5]),
                        $this->formatarValor($campos[6]), $this->formatarValor($campos[7]),
                        $this->formatarValor($campos[8])
                    ];
                    break;

                case 'E530':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E530'][] = [
                        $this->paAtual, $campos[2], $this->formatarValor($campos[3]), $campos[4],
                        $campos[5], $campos[6], $campos[7]
                    ];
                    break;

                case 'E115':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E115'][] = [
                        $this->paAtual, $campos[2],
                        $this->formatarValor($campos[3]), $campos[4] ?? ''
                    ];
                    break;

                case 'E116':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['E116'][] = [
                        $this->paAtual, $campos[2], $this->formatarValor($campos[3]),
                        $this->formatarData($campos[4]), $campos[5] ?? '',
                        $campos[6] ?? '', $campos[7] ?? '',
                        $campos[8] ?? '', $campos[9] ?? '', $campos[10] ?? ''
                    ];
                    break;

                case 'H010':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['H010'][] = [
                        $this->paAtual, $campos[2], $campos[3], $this->formatarValor($campos[4]),
                        $this->formatarValor($campos[5]), $this->formatarValor($campos[6]),
                        $campos[7], $campos[8], $campos[9], $campos[10]
                    ];
                    break;

                case 'H020':
                    if (!$this->validarCamposObrigatorios($campos, [2])) break;
                    $this->buffer['H020'][] = [
                        $this->paAtual, $campos[2], $this->formatarValor($campos[3]),
                        $this->formatarValor($campos[4])
                    ];
                    break;
            }

            if (isset($this->buffer[$reg]) && count($this->buffer[$reg]) >= $this->batchSize) {
                $this->importar();
            }
        }
        $this->importar();
        fclose($handle);
    }

    public function importar() {
        $mapeamento = [
            '0000' => ['tabela' => 'tb0000', 'campos' => 'codVer, codFin, dtIni, dtFin, nome, cnpj, cpf, uf, ie, codMun, im, suframa, indPerfil, indAtiv'],
            '0150' => ['tabela' => 'tb0150', 'campos' => 'codPart, nome, codPais, cnpj, cpf, ie, codMun, suframa, end, num, compl, bairro'],
            '0190' => ['tabela' => 'tb0190', 'campos' => 'unid, descr'],
            '0200' => ['tabela' => 'tb0200', 'campos' => 'codItem, descrItem, codBarra, codAntItem, unidInv, tipoItem, codNcm, exIpi, codGen, codLst, aliqIcms, cest'],
            '0400' => ['tabela' => 'tb0400', 'campos' => 'codNat, descrNat'],
            '0500' => ['tabela' => 'tb0500', 'campos' => 'dtAlt, codNatCc, indCta, nivel, codCta, nomeCta'],
            '0600' => ['tabela' => 'tb0600', 'campos' => 'dtAlt, codCcus, ccus'],
            'C100' => ['tabela' => 'tbC100', 'campos' => 'pa, indOper, indEmit, codPart, codMod, codSit, ser, numDoc, chvNfe, dtDoc, dtES, vlDoc, indPgto, vlDesc, vlAbatNt, vlMerc, indFrt, vlFrt, vlSeg, vlOutDa, vlBcIcms, vlIcms, vlBcIcmsSt, vlIcmsSt, vlIpi, vlPis, vlCofins, vlPisSt, vlCofinsSt'],
            'C170' => ['tabela' => 'tbC170', 'campos' => 'pa, chvC100, numItem, codItem, descrCompl, qtd, unid, vlItem, vlDesc, indMov, cstIcms, cfop, codNat, vlBcIcms, aliqIcms, vlIcms, vlBcIcmsSt, aliqIcmsSt, vlIcmsSt, indApur, cstIpi, codEnq, vlBcIpi, aliqIpi, vlIpi, cstPis, vlBcPis, aliqPisPerc, qtdBcPis, aliqPisReais, vlPis, cstCofins, vlBcCofins, aliqCofinsPerc, qtdBcCofins, aliqCofinsReais, vlCofins, codCta'],
            'C176' => ['tabela' => 'tbC176', 'campos' => 'pa, chvC100, codModUltE, numDocUltE, serUltE, dtUltE, codPartUltE, quantUltE, vlUnitUltE, vlUnitBcSt, chaveNfeUltE, numItemUltE, vlUnitBcIcmsUltE, aliqIcmsUltE, vlUnitLimiteBcIcmsUltE, vlUnitIcmsUltE, aliqStUltE, vlUnitRes, codRespRet, codMotRes, chaveNfeRet, codPartNfeRet, serNfeRet, numNfeRet, itemNfeRet, codDa, numDa, vlUnitResFcpSt'],
            'C179' => ['tabela' => 'tbC179', 'campos' => 'pa, chvC100, bcStOrigDest, icmsStRep, icmsStCompl, bcRet, icmsRet'],
            'C190' => ['tabela' => 'tbC190', 'campos' => 'pa, chvC100, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, vlBcIcmsSt, vlIcmsSt, vlRedBc, vlIpi, codObs'],
            'C197' => ['tabela' => 'tbC197', 'campos' => 'pa, chvC100, codAj, descrComplAj, codItem, vlBcIcms, aliqIcms, vlIcms, vlOutros'],
            'C300' => ['tabela' => 'tbC300', 'campos' => 'pa, codMod, ser, sub, numDocIni, numDocFin, dtDoc, vlDoc, vlPis, vlCofins, codCta'],
            'C310' => ['tabela' => 'tbC310', 'campos' => 'pa, numDocCanc'],
            'C320' => ['tabela' => 'tbC320', 'campos' => 'pa, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, vlRedBc, codObs'],
            'C321' => ['tabela' => 'tbC321', 'campos' => 'pa, codItem, qtd, unid, vlItem, vlDesc, vlBcIcms, vlIcms, vlPis, vlCofins'],
            'C350' => ['tabela' => 'tbC350', 'campos' => 'pa, chvC350, ser, subSer, numDoc, dtDoc, cnpjCpf, vlMerc, vlDoc, vlDesc, vlPis, vlCofins, codCta'],
            'C370' => ['tabela' => 'tbC370', 'campos' => 'pa, chvC350, numItem, codItem, qtd, unid, vlItem, vlDesc'],
            'C390' => ['tabela' => 'tbC390', 'campos' => 'pa, chvC350, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, vlRedBc, codObs'],
            'C500' => ['tabela' => 'tbC500', 'campos' => 'pa, chvC500, indOper, indEmit, codPart, codMod, codSit, ser, sub, codCons, numDoc, dtDoc, dtES, vlDoc, vlDesc, vlForn, vlServNt, vlTerc, vlDa, vlBcIcms, vlIcms, vlBcIcmsSt, vlIcmsSt, codInf, vlPis, vlCofins, tpLigacao, codGrupoTensao, chvDoce'],
            'C510' => ['tabela' => 'tbC510', 'campos' => 'pa, chvC500, numItem, codItem, codClass, qtd, unid, vlItem, vlDesc, cstIcms, cfop, vlBcIcms, aliqIcms, vlIcms, vlBcIcmsSt, aliqSt, vlIcmsSt, indRec, codPart, vlPis, vlCofins, codCta'],
            'C590' => ['tabela' => 'tbC590', 'campos' => 'pa, chvC500, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, vlRedBc, codObs'],
            'C800' => ['tabela' => 'tbC800', 'campos' => 'pa, chvC800, codMod, codSit, numCfe, dtDoc, vlCfe, vlPis, vlCofins, cnpjCpf, nrSat, chvCfe, vlDesc, vlMerc, vlOutDa, vlIcms, vlPisSt, vlCofinsSt'],
            'C850' => ['tabela' => 'tbC850', 'campos' => 'pa, chvC800, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, codObs'],
            'C860' => ['tabela' => 'tbC860', 'campos' => 'pa, chvC800, codMod, nrSat, dtDoc, docIni, docFim'],
            'C890' => ['tabela' => 'tbC890', 'campos' => 'pa, chvC800, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, codObs'],
            'D100' => ['tabela' => 'tbD100', 'campos' => 'pa, chvD100, indOper, indEmit, codPart, codMod, codSit, ser, sub, numDoc, chvCte, dtDoc, dtES, vlDoc, vlDesc, indFrt, vlServ, vlBcIcms, vlIcms, vlNt, codInf, codCta, codMunOrig, codMunDest'],
            'D110' => ['tabela' => 'tbD110', 'campos' => 'pa, chvD100, numItem, codItem, vlServ, vlOut'],
            'D190' => ['tabela' => 'tbD190', 'campos' => 'pa, chvD100, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, vlRedBc, codObs'],
            'D500' => ['tabela' => 'tbD500', 'campos' => 'pa, chvD500, indOper, indEmit, codPart, codMod, codSit, ser, sub, numDoc, dtDoc, dtES, vlDoc, vlDesc, vlServ, vlServNt, vlTerc, vlDa, vlBcIcms, vlIcms, codInf, vlPis, vlCofins, codCta, tpAssinante'],
            'D510' => ['tabela' => 'tbD510', 'campos' => 'pa, chvD500, numItem, codItem, codClass, qtd, unid, vlItem, vlDesc, cstIcms, cfop, vlBcIcms, aliqIcms, vlIcms, vlBcIcmsSt, vlIcmsSt, indRec, codPart, vlPis, vlCofins, codCta'],
            'D590' => ['tabela' => 'tbD590', 'campos' => 'pa, chvD500, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, vlBcIcmsUf, vlIcmsUf, vlRedBc, codObs'],
            'D600' => ['tabela' => 'tbD600', 'campos' => 'pa, chvD600, codMod, codMun, ser, sub, codCons, qtdCons, dtDoc, vlDoc, vlDesc, vlServ, vlServNt, vlTerc, vlDa, vlBcIcms, vlIcms, vlPis, vlCofins'],
            'D610' => ['tabela' => 'tbD610', 'campos' => 'pa, chvD600, codClass, codItem, qtd, unid, vlItem, vlDesc, cstIcms, cfop, aliqIcms, vlBcIcms, vlIcms, vlBcIcmsUf, vlIcmsUf, vlRedBc, vlPis, vlCofins, codCta'],
            'D690' => ['tabela' => 'tbD690', 'campos' => 'pa, chvD600, cstIcms, cfop, aliqIcms, vlOpr, vlBcIcms, vlIcms, vlBcIcmsUf, vlIcmsUf, vlRedBc, codObs'],
            'E110' => ['tabela' => 'tbE110', 'campos' => 'pa, vlTotDebitos, vlAjDebitos, vlTotAjDebitos, vlEstornosCred, vlTotCreditos, vlAjCreditos, vlTotAjCreditos, vlEstornosDeb, vlSldCredorAnt, vlSldApurado, vlTotDed, vlIcmsRecolher, vlSldCredorTransportar, debEsp'],
            'E111' => ['tabela' => 'tbE111', 'campos' => 'pa, codAjuApur, descrComplAj, vlAjuApur'],
            'E113' => ['tabela' => 'tbE113', 'campos' => 'pa, codAjuApur, codPart, codMod, ser, sub, numDoc, dtDoc, codItem, vlAjItem, chvDoce'],
            'E210' => ['tabela' => 'tbE210', 'campos' => 'pa, indMovSt, vlSldCredAntSt, vlDevolSt, vlRessarcSt, vlOutCredSt, vlAjCreditosSt, vlRetencaoSt, vlOutDebSt, vlAjDebitosSt, vlSldDevAntSt, vlDeducoesSt, vlIcmsRecolSt, vlSldCredStTran, debEspSt'],
            'E220' => ['tabela' => 'tbE220', 'campos' => 'pa, codAjApur, descrComplAj, vlAjApur'],
            'E230' => ['tabela' => 'tbE230', 'campos' => 'pa, numDa, numProc, indProc, proc, txtCompl'],
            'E240' => ['tabela' => 'tbE240', 'campos' => 'pa, codPart, codMod, ser, sub, numDoc, dtDoc, codItem, vlAjItem'],
            'E250' => ['tabela' => 'tbE250', 'campos' => 'pa, codOr, vlOr, dtVcto, codRec, numProc, indProc, proc, txtCompl, mesRef'],
            'E510' => ['tabela' => 'tbE510', 'campos' => 'pa, cfop, cstIpi, vlContIpi, vlBcIpi, vlIpi'],
            'E520' => ['tabela' => 'tbE520', 'campos' => 'pa, vlSdAntIpi, vlDebIpi, vlCredIpi, vlOdIpi, vlOcIpi, vlScIpi, vlSdIpi'],
            'E530' => ['tabela' => 'tbE530', 'campos' => 'pa, indAj, vlAj, codAj, indDoc, numDoc, descrAj'],
            'H010' => ['tabela' => 'tbH010', 'campos' => 'pa, codItem, unid, qtd, vlUnit, vlItem, indProp, codPart, txtCompl, codCta'],
            'H020' => ['tabela' => 'tbH020', 'campos' => 'pa, cstIcms, bcIcms, vlIcms'],
            '0205' => ['tabela' => 'tb0205', 'campos' => 'descrAntItem, dtIni, dtFim, codAntItem'],
            'C110' => ['tabela' => 'tbC110', 'campos' => 'pa, chvC100, codInf, txtCompl'],
            'C195' => ['tabela' => 'tbC195', 'campos' => 'pa, chvC100, codObs, txtCompl'],
            'E115' => ['tabela' => 'tbE115', 'campos' => 'pa, codInfAdic, vlInfAdic, descrComplAj'],
            'E116' => ['tabela' => 'tbE116', 'campos' => 'pa, codOr, vlOr, dtVcto, codRec, numProc, indProc, proc, txtCompl, mesRef']
        ];

        foreach ($this->buffer as $reg => $dados) {
            if (empty($dados)) continue;

            // Filtrar registros com campos principais vazios
            $dadosFiltrados = array_filter($dados, function($row) use ($reg) {
                return $this->validarRegistro($row, $reg);
            });

            if (empty($dadosFiltrados)) {
                $this->buffer[$reg] = [];
                continue;
            }

            $info = $mapeamento[$reg];
            $firstRow = reset($dadosFiltrados);
            $placeholders = '(' . implode(',', array_fill(0, count($firstRow), '?')) . ')';
            $allPlaceholders = implode(',', array_fill(0, count($dadosFiltrados), $placeholders));
            
            $sql = "INSERT INTO {$this->banco}.{$info['tabela']} ({$info['campos']}) VALUES $allPlaceholders";
            
            try {
                $stmt = $this->conn->prepare($sql);
                
                $params = [];
                foreach ($dadosFiltrados as $row) {
                    foreach ($row as $val) $params[] = $val;
                }
                
                $stmt->execute($params);
            } catch (PDOException $e) {
                // Log do erro se necessário
                error_log("Erro ao inserir registro {$reg}: " . $e->getMessage());
            }
            
            $this->buffer[$reg] = [];
        }
    }
}
?>