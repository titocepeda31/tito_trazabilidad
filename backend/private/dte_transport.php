<?php
declare(strict_types=1);

/** Provider boundary for outbound calls. Payloads and stored evidence retain their original format.
 * Do not infer a provider from user input or reroute an existing attempt on failure.
 */
interface TitoDteTransport {
    public function submitCommercial(int $biz,string $key,string $idem,string $body):array;
    public function submitSandbox(string $key,string $idempotency,string $body):array;
    public function searchCommercial(string $key,array $origin,int $page):array;
    public function probeSandbox(int $biz):array;
    public function searchSandbox(string $key,array $origin,int $page):array;
    public function lookup(string $environment,string $path,string $key):array;
    public function sandboxFile(array $a,string $kind,string $key):string;
    public function commercialFile(string $rut,int $type,string $folio,string $kind,string $key):string;
    public function labFile(array $a,string $kind,string $key):string;
}

function titoDteTransport():TitoDteTransport {
    require_once __DIR__.'/dte_openfactura_transport.php';
    static $adapter;
    return $adapter??=new TitoOpenFacturaTransport();
}
