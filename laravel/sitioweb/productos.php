<?php
$config=require __DIR__.'/mi_sistema_mvc/config/public-catalog.php';
$query=[];
foreach(['q'=>'q','min_price'=>'minimo','max_price'=>'maximo'] as $old=>$new){if(isset($_GET[$old])&&is_scalar($_GET[$old])){$query[$new]=$_GET[$old];}}
if(!empty($_GET['cat'])){$ids=array_filter(array_map('intval',(array)$_GET['cat']),fn($id)=>$id>0);if($ids){$query['categoria']=reset($ids);}}
if(isset($_GET['order'])&&is_string($_GET['order'])){$query['orden']=match($_GET['order']){'price-asc'=>'precio_asc','price-desc'=>'precio_desc',default=>'nombre'};}
header('Location: '.$config['path'].($query?'?'.http_build_query($query):''),true,302);
exit;
