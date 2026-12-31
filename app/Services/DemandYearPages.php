<?php
declare(strict_types=1);
namespace App\Services;

/** Una página del comparativo por lote actual. Cada año conserva su propio cursor. */
final class DemandYearPages
{
    private ?int $cursor=0;
    private array $pages=[];

    public function __construct(private int $year){}

    public function read(array $queries,callable $fetch):array
    {
        $detail=$queries['detail'];
        if($detail['year']!==$this->year){
            $key=serialize($queries);
            if(!isset($this->pages[$key]))return $fetch($queries);
            $raw=gzuncompress($this->pages[$key]);
            unset($this->pages[$key]);
            return $raw===false?$fetch($queries):['detail'=>[$raw,200]];
        }
        if($this->cursor===null)return $fetch($queries);
        unset($detail['cursor']);
        $detail['year']=$this->year-1;
        if($this->cursor)$detail=['cursor'=>$this->cursor]+$detail;
        $batch=$fetch($queries+['prior22'=>$detail]);
        $pair=$batch['prior22']??[];
        unset($batch['prior22']);
        $page=($pair[1]??0)===200?json_decode($pair[0],true):null;
        $next=(int)($page['paginacion']['siguiente_cursor']??0);
        $last=$this->cursor;
        $this->cursor=null;
        // Si falla el anticipo, el lector normal volverá a pedir esta página.
        if(ReportesApi::valid($page)&&($page['tema']??null)===$detail['tema']&&is_array($page['filas']??null)){
            $packed=gzcompress($pair[0],1);
            if($packed!==false){
                $this->pages[serialize(['detail'=>$detail])]=$packed;
                if($page['filas']&&$next>$last)$this->cursor=$next;
            }
        }
        return $batch;
    }
}
