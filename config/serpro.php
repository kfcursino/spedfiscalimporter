<?php
/**
 * Credenciais da API SERPRO - PGDAS-D
 *
 * Obtenha Consumer Key e Consumer Secret em:
 * https://apihub.serpro.gov.br  (portal do desenvolvedor SERPRO)
 *
 * Ambientes disponíveis:
 *   'trial'    → apigateway.serpro.gov.br  (homologação, credenciais de teste do portal)
 *   'sandbox'  → api-sandbox.serpro.gov.br (sandbox oficial, credenciais dedicadas)
 *   'producao' → apigateway.serpro.gov.br  (produção, CNPJ deve estar autorizado)
 */
return [
    'consumer_key'    => '',         // Cole sua Consumer Key aqui
    'consumer_secret' => '',         // Cole seu Consumer Secret aqui
    'ambiente'        => 'sandbox',  // 'trial' | 'sandbox' | 'producao'
];
