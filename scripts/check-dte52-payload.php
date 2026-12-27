<?php
declare(strict_types=1);
// Export synthetic payloads built by the real generators; never loads application config.
ob_start();
require __DIR__.'/../backend/tests/dte_guide_transport_schema_test.php';
ob_end_clean();
echo dteSandboxJson(['commercial'=>$p,'laboratory'=>$lab]);
