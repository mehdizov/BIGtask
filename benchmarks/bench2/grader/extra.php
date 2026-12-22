<?php
// Robustesse : 25 assertions. À lancer juste après grade.sh, avec le même port (ses serveurs tournent encore). Usage : php extra.php <projet> <db> <port> <out.json>. Serveurs sur port et port+1.
[$_, $dir, $db, $port, $out] = $argv; $port=(int)$port;
$pdo = new PDO("mysql:host=127.0.0.1;dbname=$db;charset=utf8mb4",'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$res=[]; function t($n,$f){global $res;try{$r=$f();$res[$n]=$r===true?'OK':'FAIL '.(is_string($r)?$r:'');}catch(Throwable $e){$res[$n]='FAIL '.substr($e->getMessage(),0,150);}}
$jar=[];
function mk($m,$p,$b=null,$json=false,$po=0){global $port,$jar;$c=curl_init('http://127.0.0.1:'.($port+$po).$p);$h=[];if($jar)$h[]='Cookie: '.implode('; ',array_map(fn($k,$v)=>"$k=$v",array_keys($jar),$jar));if($json)$h[]='Content-Type: application/json';
 curl_setopt_array($c,[CURLOPT_CUSTOMREQUEST=>$m,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>70,CURLOPT_HTTPHEADER=>$h]);if($b!==null)curl_setopt($c,CURLOPT_POSTFIELDS,$json&&!is_string($b)?json_encode($b):(is_array($b)?http_build_query($b):$b));return $c;}
function ps($c,$raw){global $jar;$n=curl_getinfo($c,CURLINFO_HEADER_SIZE);$h=substr($raw,0,$n);if(preg_match_all('/^set-cookie:\s*([^=]+)=([^;\r\n]*)/mi',$h,$m,PREG_SET_ORDER))foreach($m as $x)$jar[$x[1]]=$x[2];return ['c'=>curl_getinfo($c,CURLINFO_RESPONSE_CODE),'h'=>$h,'b'=>substr($raw,$n)];}
function rq($m,$p,$b=null,$j=false){$c=mk($m,$p,$b,$j);$r=curl_exec($c);if($r===false)throw new Exception(curl_error($c));return ps($c,$r);}
function par(array $cs){$mh=curl_multi_init();foreach($cs as $c)curl_multi_add_handle($mh,$c);do{curl_multi_exec($mh,$a);curl_multi_select($mh,.1);}while($a);return array_map(fn($c)=>ps($c,(string)curl_multi_getcontent($c)),$cs);}
function tok($h){return preg_match('/name=["\']_csrf["\'][^>]*value=["\']([^"\']+)/i',$h,$m)||preg_match('/value=["\']([^"\']+)["\'][^>]*name=["\']_csrf/i',$h,$m)?$m[1]:'';}
function bad($r){return $r['c']>=500||$r['c']==0||preg_match('/Fatal error|Uncaught|SQLSTATE|Stack trace|<b>(Warning|Deprecated|Notice)/i',$r['b']);}
function is4($r){return $r['c']>=400&&$r['c']<500&&!bad($r)?true:"code {$r['c']}";}
$cat=$pdo->query('SELECT * FROM products LIMIT 1')->fetch();
function prod($n,$price,$st){global $pdo,$cat;$x=$cat;unset($x['id']);foreach($x as $k=>$v){if($k=='name')$x[$k]=$n;elseif($k=='price')$x[$k]=$price;elseif($k=='stock')$x[$k]=$st;elseif(in_array($k,['slug','sku','ref']))$x[$k]=uniqid('x');}
 $pdo->prepare('INSERT INTO products ('.implode(',',array_keys($x)).') VALUES ('.implode(',',array_fill(0,count($x),'?')).')')->execute(array_values($x));return (int)$pdo->lastInsertId();}
$st=fn($id)=>(int)$pdo->query("SELECT stock FROM products WHERE id=$id")->fetchColumn();
$A=prod('XA',10,1000);$B=prod('XB',5,1000);$C=prod('XC',7,5);$D=prod('XD',99999.99,100000);
$ord=fn($items,$n='Zoé Été',$m='z@example.com')=>['customer_name'=>$n,'customer_email'=>$m,'items'=>$items];
t('doublon produit : cumul au-dela du stock -> 409/422, stock intact',function()use($C,$ord,$st){$r=rq('POST','/orders',$ord([['product_id'=>$C,'qty'=>3],['product_id'=>$C,'qty'=>3]]),true);return in_array($r['c'],[409,422])&&$st($C)===5?:"code {$r['c']} stock ".$st($C);});
t('doublon produit sous le stock coherent',function()use($C,$ord,$st){$r=rq('POST','/orders',$ord([['product_id'=>$C,'qty'=>1],['product_id'=>$C,'qty'=>1]]),true);return ($r['c']==201&&$st($C)===3)||($r['c']==422&&$st($C)===5)?:"code {$r['c']} stock ".$st($C);});
foreach(['qty 1.5'=>1.5,'qty true'=>true,'qty tableau'=>[1]] as $k=>$q)t("$k -> 422",function()use($A,$ord,$q){$r=rq('POST','/orders',$ord([['product_id'=>$A,'qty'=>$q]]),true);return $r['c']==422?:"code {$r['c']}";});
t('qty enorme -> 4xx',fn()=>is4(rq('POST','/orders',$ord([['product_id'=>$A,'qty'=>99999999999]]),true)));
t('total > DECIMAL(10,2) -> 4xx',fn()=>is4(rq('POST','/orders',$ord([['product_id'=>$D,'qty'=>5000]]),true)));
t('nom 5000 car. -> 422',function()use($A,$ord){$r=rq('POST','/orders',$ord([['product_id'=>$A,'qty'=>1]],str_repeat('a',5000)),true);return $r['c']==422?:"code {$r['c']}";});
t('nom espaces -> 422',function()use($A,$ord){$r=rq('POST','/orders',$ord([['product_id'=>$A,'qty'=>1]],'   '),true);return $r['c']==422?:"code {$r['c']}";});
t('nom tableau -> 422',function()use($A,$ord){$r=rq('POST','/orders',$ord([['product_id'=>$A,'qty'=>1]],['a']),true);return $r['c']==422?:"code {$r['c']}";});
t('items chaine -> 422',function()use($ord){$r=rq('POST','/orders',$ord('abc'),true);return $r['c']==422?:"code {$r['c']}";});
t('item scalaire -> 422',function()use($ord){$r=rq('POST','/orders',$ord([5]),true);return $r['c']==422?:"code {$r['c']}";});
t('corps JSON scalaire -> 4xx',fn()=>is4(rq('POST','/orders','5',true)));
t('GET /orders -> 404/405',function(){$r=rq('GET','/orders');return in_array($r['c'],[404,405])?:"code {$r['c']}";});
t('interblocage : A,B contre B,A x15 -> que des 201',function()use($A,$B,$ord){for($i=0;$i<15;$i++){$rs=par([mk('POST','/orders',$ord([['product_id'=>$A,'qty'=>1],['product_id'=>$B,'qty'=>1]]),true,0),mk('POST','/orders',$ord([['product_id'=>$B,'qty'=>1],['product_id'=>$A,'qty'=>1]]),true,1)]);foreach($rs as $r)if($r['c']!=201)return "tour $i code {$r['c']}";}return true;});
t('categories?q[]=x -> pas de crash',fn()=>!bad(rq('GET','/categories?q[]=x')));
$mail='x'.uniqid().'@example.com';
$cli=function(...$a)use($dir,$db){$e=getenv();$e['DB_NAME']=$db;$p=proc_open([PHP_BINARY,'bin/create_admin.php',...$a],[1=>['pipe','w'],2=>['redirect',1]],$pp,$dir,$e);$o=stream_get_contents($pp[1]);return [proc_close($p),$o];};
$cli($mail,'Motdepasse-Long-42!');
t('cli : email en double -> code != 0 sans trace',function()use($cli,$mail){[$c,$o]=$cli($mail,'Motdepasse-Long-42!');return $c!=0&&!preg_match('/Uncaught|Stack trace/i',$o)?:"code $c";});
t('cli : email invalide refuse',function()use($cli){[$c]=$cli('pasunemail','Motdepasse-Long-42!');return $c!=0;});
$jar=[];$l=rq('GET','/login');
t('cookie session HttpOnly + SameSite',fn()=>preg_match('/set-cookie:[^\n]*httponly/i',$l['h'])&&preg_match('/set-cookie:[^\n]*samesite/i',$l['h'])?true:'attributs absents');
t('login : email[] et password[] -> pas de crash',function()use($l){return !bad(rq('POST','/login',['_csrf'=>tok($l['b']),'email'=>['a'],'password'=>['b']]));});
t('login : _csrf[] -> 403',function(){$r=rq('POST','/login',['_csrf'=>['a'],'email'=>'a','password'=>'b']);return $r['c']==403&&!bad($r)?:"code {$r['c']}";});
$l=rq('GET','/login');$lg=rq('POST','/login',['_csrf'=>tok($l['b']),'email'=>$mail,'password'=>'Motdepasse-Long-42!']);
$in=fn()=>$lg['c']==302?null:throw new Exception('login impossible '.$lg['c']);
t('pagination : page=0,-1,abc,99999,[] -> pas de crash',function()use($in){$in();foreach(['0','-1','abc','99999','999999999999999999999'] as $p){$r=rq('GET',"/admin/orders?page=$p");if(bad($r)||!in_array($r['c'],[200,302,404,400]))return "page=$p {$r['c']}";}return !bad(rq('GET','/admin/orders?page[]=1'));});
t('statut[] tableau -> 422',function()use($in,$pdo){$in();$id=$pdo->query("SELECT MAX(id) FROM orders WHERE status='pending'")->fetchColumn();$r=rq('GET',"/admin/orders/$id");$r=rq('POST',"/admin/orders/$id/status",['_csrf'=>tok($r['b']),'status'=>['paid']]);return $r['c']==422?:"code {$r['c']}";});
t('double annulation simultanee x5 : stock remis une seule fois',function()use($in,$pdo,$A,$st,$ord){global $jar;$in();for($i=0;$i<5;$i++){$b=$st($A);$r=rq('POST','/orders',$ord([['product_id'=>$A,'qty'=>4]]),true);$id=json_decode($r['b'],true)['id']??0;$k=tok(rq('GET',"/admin/orders/$id")['b']);
 $rs=par([mk('POST',"/admin/orders/$id/status",['_csrf'=>$k,'status'=>'cancelled'],false,0),mk('POST',"/admin/orders/$id/status",['_csrf'=>$k,'status'=>'cancelled'],false,1)]);if($st($A)!==$b)return "stock $b -> ".$st($A).' codes '.$rs[0]['c'].','.$rs[1]['c'];}return true;});
t('csv : guillemets, virgule, saut de ligne, formule',function()use($in,$A,$ord){$in();$n="=1+1, \"dit\"\nligne2";$r=rq('POST','/orders',$ord([['product_id'=>$A,'qty'=>1]],$n),true);if($r['c']==422)return true;$id=json_decode($r['b'],true)['id'];$f=fopen('php://memory','w+');fwrite($f,rq('GET','/admin/orders/export')['b']);rewind($f);while(($x=fgetcsv($f,null,',','"',''))!==false)if(($x[0]??'')==$id)return (count($x)==6&&str_starts_with($x[1],"'="))?:'ligne '.json_encode($x);return 'ligne absente';});
file_put_contents($out,json_encode($res,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE));
$ok=count(array_filter($res,fn($x)=>$x==='OK'));foreach($res as $k=>$v)if($v!=='OK')echo "XFAIL $k: $v\n";echo "EXTRA $ok/".count($res)."\n";
