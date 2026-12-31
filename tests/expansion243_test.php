<?php
require __DIR__.'/../app/autoload.php';
use App\Services\Expansion243;
if(Expansion243::ranges('2026-12',3)!==[2026=>[10,12]]||
   Expansion243::ranges('2027-01',3)!==[2026=>[11,12],2027=>[1,1]]||
   Expansion243::ranges('2026-11',12)!==[2025=>[12,12],2026=>[1,11]]||
   Expansion243::ranges('2026-12',12)!==[2026=>[1,12]])throw new RuntimeException();
echo "OK ventanas móviles\n";
