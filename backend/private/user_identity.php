<?php
declare(strict_types=1);

// Additive profile data only. Old schemas keep authentication and user management working.
function userFullNameReady(PDO $db): bool {
    static $ready = new WeakMap();
    if (!isset($ready[$db])) {
        $st=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='full_name'");
        $ready[$db]=(bool)$st->fetchColumn();
    }
    return $ready[$db];
}
function userFullNameSql(PDO $db,bool $qualified=false): string {
    return userFullNameReady($db)?($qualified?'users.full_name':'full_name'):'NULL';
}
function userFullNameValue(mixed $value): ?string {
    if ($value===null) return null;
    if (!is_string($value)||preg_match('//u',$value)!==1||preg_match('/[\x00-\x1F\x7F]/u',$value)) {
        throw new HttpError('Nombre completo inválido.',422,'full_name');
    }
    $value=trim(preg_replace('/\p{Z}+/u',' ',$value));
    if (mb_strlen($value,'UTF-8')>160) throw new HttpError('El nombre completo admite hasta 160 caracteres.',422,'full_name');
    return $value===''?null:$value;
}
