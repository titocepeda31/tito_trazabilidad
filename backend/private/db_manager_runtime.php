<?php
declare(strict_types=1);
// Private config factory for Tito DB Manager CLI. Never expose this file through HTTP.
if(PHP_SAPI!=='cli')throw new RuntimeException('Private CLI configuration only.');
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/http.php';
require_once __DIR__.'/access_roles.php';
require_once __DIR__.'/db_manager.php';
return dbManagerPackageConfig();
