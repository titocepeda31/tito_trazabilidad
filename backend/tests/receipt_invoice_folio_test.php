<?php
declare(strict_types=1);
require __DIR__.'/../private/receipt_xml.php';
foreach([['000123','123'],[' 123 ','123'],['123','123'],['000',null],['ABC123',null],['12-3',null],['',null],[null,null]] as [$input,$expected]){
    if(receiptInvoiceFolio($input)!==$expected)throw new RuntimeException('Normalización de folio inválida');
}
echo "OK folios de recepción\n";
