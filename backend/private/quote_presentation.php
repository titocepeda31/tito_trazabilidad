<?php
declare(strict_types=1);

// RT-020: optional server-managed, company-scoped presentation; never accepts bank data from a quote request.
function quotePresentationExtras(?string $raw,?string $logo):array {
    $out=['bank'=>null,'logo'=>null,'conditions'=>null];
    $config=is_string($raw)&&strlen($raw)<=8192?json_decode($raw,true):null;
    if(is_array($config)){
        $bank=$config['bank']??null;
        if(is_array($bank)){
            $clean=[];foreach(['holder'=>160,'rut'=>16,'bank'=>100,'account_type'=>80,'account_number'=>60,'email'=>160] as $k=>$max){
                $v=$bank[$k]??'';$clean[$k]=is_string($v)&&mb_strlen(trim($v))<=$max&&!preg_match('/[\x00-\x1F\x7F]/',$v)?trim($v):'';
            }
            if($clean['holder']!==''&&$clean['bank']!==''&&$clean['account_type']!==''&&$clean['account_number']!==''&&($clean['email']===''||filter_var($clean['email'],FILTER_VALIDATE_EMAIL)))$out['bank']=$clean;
        }
        $conditions=$config['conditions']??null;
        if(is_string($conditions)&&mb_strlen(trim($conditions))<=1000&&trim($conditions)!=='')$out['conditions']=trim($conditions);
    }
    if(is_string($logo)&&strlen($logo)<=350000&&preg_match('~^data:image/(png|jpeg);base64,([A-Za-z0-9+/=]+)$~D',$logo,$m)){
        $bytes=base64_decode($m[2],true);
        if($bytes!==false&&strlen($bytes)<=250000){
            $info=@getimagesizefromstring($bytes);
            if($info&&$info['mime']==='image/'.$m[1]&&$info[0]>0&&$info[1]>0&&$info[0]<=1200&&$info[1]<=1200)$out['logo']=$logo;
        }
    }
    return $out;
}
function quotePresentation(PDO $db,int $biz):array {
    $s=$db->prepare('SELECT name FROM businesses WHERE id=?');$s->execute([$biz]);$name=$s->fetchColumn();$s->closeCursor();
    $company=['name'=>$name?:'Negocio'];
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='business_profiles'");$ready=(int)$s->fetchColumn()===1;$s->closeCursor();
    if($ready){$s=$db->prepare('SELECT legal_name,tax_id,address,city,email,phone FROM business_profiles WHERE business_id=?');$s->execute([$biz]);$company=array_merge($company,$s->fetch()?:[]);$s->closeCursor();}
    $raw=getenv('TITO_QUOTE_PRESENTATION_'.$biz);$logo=getenv('TITO_QUOTE_LOGO_'.$biz);
    return ['company'=>$company,...quotePresentationExtras($raw===false?null:$raw,$logo===false?null:$logo)];
}
