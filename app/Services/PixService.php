<?php
declare(strict_types=1);

namespace App\Services;

final class PixService
{
    private static function field(string $id,string $value): string
    {
        return $id.str_pad((string)strlen($value),2,'0',STR_PAD_LEFT).$value;
    }

    private static function cleanAscii(string $value,int $max): string
    {
        $v=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value) ?: $value;
        $v=strtoupper(preg_replace('/[^A-Z0-9 .-]/i','',$v) ?? '');
        return substr(trim($v),0,$max);
    }

    public static function normalizeKey(string $key,string $type='PHONE'): string
    {
        $key=trim($key);$type=strtoupper(trim($type));
        if($type==='PHONE'){
            $digits=preg_replace('/\D+/','',$key) ?? '';
            if(strlen($digits)===11) return '+55'.$digits;
            if(strlen($digits)===13 && str_starts_with($digits,'55')) return '+'.$digits;
            return $key;
        }
        if($type==='CPF') return preg_replace('/\D+/','',$key) ?? '';
        if($type==='CNPJ') return strtoupper(preg_replace('/[^A-Z0-9]/i','',$key) ?? '');
        if($type==='EMAIL') return strtolower($key);
        return $key;
    }

    public static function payload(string $key,string $merchantName,string $merchantCity,float $amount,string $txid,string $description='Assinatura ERP'): string
    {
        $key=trim($key);if($key==='')throw new \InvalidArgumentException('Chave PIX não configurada.');
        $name=self::cleanAscii($merchantName,25);$city=self::cleanAscii($merchantCity,15);
        if($name===''||$city==='')throw new \InvalidArgumentException('Nome e cidade do recebedor PIX são obrigatórios.');
        $txid=self::cleanAscii($txid,25) ?: '***';
        $gui=self::field('00','BR.GOV.BCB.PIX');
        $mai=$gui.self::field('01',$key);
        $desc=self::cleanAscii($description,50);if($desc!=='')$mai.=self::field('02',$desc);
        $payload=self::field('00','01');
        $payload.=self::field('26',$mai);
        $payload.=self::field('52','0000');
        $payload.=self::field('53','986');
        if($amount>0)$payload.=self::field('54',number_format($amount,2,'.',''));
        $payload.=self::field('58','BR');
        $payload.=self::field('59',$name);
        $payload.=self::field('60',$city);
        $payload.=self::field('62',self::field('05',$txid));
        $payload.='6304';
        return $payload.self::crc16($payload);
    }

    public static function crc16(string $payload): string
    {
        $crc=0xFFFF;$poly=0x1021;
        for($i=0,$len=strlen($payload);$i<$len;$i++){
            $crc^=(ord($payload[$i])<<8);
            for($bit=0;$bit<8;$bit++)$crc=(($crc&0x8000)!==0)?(($crc<<1)^$poly):($crc<<1);
            $crc&=0xFFFF;
        }
        return strtoupper(str_pad(dechex($crc),4,'0',STR_PAD_LEFT));
    }
}
