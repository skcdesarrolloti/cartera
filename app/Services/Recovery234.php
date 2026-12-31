<?php
declare(strict_types=1);
namespace App\Services;

final class Recovery234
{
    // A search can have several tickets and appear in different report periods.
    public static function key(string $search):string
    {
        return $search===''?'':hash('sha256',$search);
    }

    public static function selection(string $json):array
    {
        $ids=json_decode($json,true,4,JSON_THROW_ON_ERROR);
        if(!is_array($ids)||!array_is_list($ids)||!$ids)throw new \InvalidArgumentException();
        foreach($ids as $id)if(!is_string($id)||!preg_match('/^[a-f0-9]{64}$/D',$id))throw new \InvalidArgumentException();
        return array_fill_keys($ids,true);
    }

    public static function snapshot(array $records):array
    {
        $map=[];
        foreach($records as $row){
            $key=$row[8]??'';
            if(!$key||!array_filter($row[3],static fn($n)=>$n>0))continue;
            $map[$key]=array_slice($row,0,8);
        }
        return $map;
    }

    public static function update(array &$board,string $op,array $selected,array $source,int $actor,string $period,?callable $create=null):int
    {
        $pending=$board['pending']??[];
        if(!$selected||!$actor)throw new \InvalidArgumentException();
        if($op==='transfer'){
            if(array_diff_key($selected,$source))throw new \InvalidArgumentException();
            $new=array_diff_key($selected,$pending,$board['assigned']??[]);
            foreach($new as $key=>$_){
                $pending[$key]=['row'=>$source[$key],'by'=>$actor,'period'=>$period,'at'=>date('c')];
            }
            $board['pending']=$pending;
            return count($new);
        }
        if(array_diff_key($selected,$pending))throw new \DomainException();
        if($op==='campaign'&&$create){
            $task=$create(count($selected));
            if($task<=0)throw new \RuntimeException();
            foreach($selected as $key=>$_){
                $board['assigned'][$key]=$task;
                $board['campaigns'][$task][$key]=$pending[$key];
            }
        }elseif($op!=='remove')throw new \InvalidArgumentException();
        $board['pending']=array_diff_key($pending,$selected);
        return count($selected);
    }
}
