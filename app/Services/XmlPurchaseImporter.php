<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class XmlPurchaseImporter
{
    public function parse(string $xmlContent): array
    {
        if (strlen($xmlContent) > 12 * 1024 * 1024) throw new RuntimeException('XML excede 12 MB.');
        if (!function_exists('simplexml_load_string')) throw new RuntimeException('Extensão SimpleXML não está disponível no servidor.');

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        if (!$xml) throw new RuntimeException('Arquivo XML inválido ou corrompido.');

        $nfe = $xml->NFe ?? $xml->protNFe?->NFe ?? $xml;
        $inf = $nfe->infNFe ?? null;
        if (!$inf) throw new RuntimeException('Estrutura de NF-e não identificada.');

        $id = (string)($inf->attributes()->Id ?? '');
        $key = str_starts_with($id,'NFe') ? substr($id,3) : $id;
        $supplier = (string)($inf->emit->CNPJ ?? $inf->emit->CPF ?? '');
        $items = [];
        foreach ($inf->det as $det) {
            $prod = $det->prod;
            $items[] = [
                'supplier_code'=>(string)$prod->cProd,
                'ean'=>(string)$prod->cEAN,
                'name'=>(string)$prod->xProd,
                'ncm'=>(string)$prod->NCM,
                'cfop'=>(string)$prod->CFOP,
                'unit'=>(string)$prod->uCom,
                'quantity'=>(float)$prod->qCom,
                'unit_cost'=>(float)$prod->vUnCom,
                'total'=>(float)$prod->vProd,
            ];
        }
        return ['access_key'=>$key,'supplier_document'=>$supplier,'items'=>$items];
    }
}
