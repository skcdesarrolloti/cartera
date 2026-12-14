<?php
declare(strict_types=1);
namespace App\Services;

/** Resultados derivados privados, identificados por todos sus datos y versión del motor. */
final class ForecastCalculationCache
{
    private string $directory;
    public function __construct(?string $directory=null)
    {
        $this->directory=$directory??rtrim(sys_get_temp_dir(),'/\\').'/cartera-forecast-'.substr(hash('sha256',dirname(__DIR__,2)),0,16);
    }
    private function path(string $key):string
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new \InvalidArgumentException('Clave de cálculo inválida.');
        return $this->directory.'/'.$key.'.json';
    }
    public function get(string $key):?array
    {
        $file=$this->path($key);if(!is_file($file))return null;
        $json=@file_get_contents($file);if($json===false)return null;
        try{$out=json_decode($json,true,512,JSON_THROW_ON_ERROR);return is_array($out)?$out:null;}catch(\JsonException){return null;}
    }
    public function remember(string $key,callable $calculate,bool $deferIfBusy=false):array
    {
        if(($hit=$this->get($key))!==null)return $hit;
        if(!is_dir($this->directory)&&!@mkdir($this->directory,0700,true)&&!is_dir($this->directory))return $calculate();
        $file=$this->path($key);$lock=@fopen($file.'.lock','c');
        if(!$lock)return $calculate();
        @chmod($file.'.lock',0600);
        if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);if($deferIfBusy)throw new \RuntimeException('Este pronóstico se está calculando en otra solicitud. Espera unos segundos y vuelve a calcular.');return $calculate();}
        try{
            if(($hit=$this->get($key))!==null)return $hit;
            $out=$calculate();$tmp=@tempnam($this->directory,'forecast-');
            if($tmp!==false){try{@chmod($tmp,0600);if(@file_put_contents($tmp,json_encode($out,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION))!==false)@rename($tmp,$file);}finally{if(is_file($tmp))@unlink($tmp);}}
            return $out;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
