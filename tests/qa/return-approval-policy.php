<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/private/return_approval_policy.php';

$expected = [
    'return' => ['approve' => 'can_approve_returns', 'direct' => 'can_return_without_approval'],
    'cancel' => ['approve' => 'can_approve_cancellations', 'direct' => 'can_cancel_without_approval'],
];
$checks = 0;
$check = static function (bool $ok) use (&$checks): void {
    if (!$ok) throw new RuntimeException('Return approval policy check failed: ' . ($checks + 1));
    ++$checks;
};
foreach ($expected as $operation => $modes) {
    foreach ($modes as $mode => $permission) {
        $check(titoReturnApprovalPermission($operation, $mode) === $permission);
    }
    $check(titoReturnApprovalAllowed($operation, 'approve', 2, 1, true));
    $check(!titoReturnApprovalAllowed($operation, 'approve', 1, 1, true));
    $check(!titoReturnApprovalAllowed($operation, 'approve', 2, 1, false));
    $check(!titoReturnApprovalAllowed($operation, 'approve', 2, null, true));
    $check(titoReturnApprovalAllowed($operation, 'direct', 1, null, true));
    $check(!titoReturnApprovalAllowed($operation, 'direct', 1, null, false));
    $check(!titoReturnApprovalAllowed($operation, 'direct', 1, 1, true));
    $check(!titoReturnApprovalAllowed($operation, 'direct', 0, null, true));
}
$check(!titoReturnApprovalAllowed('unknown', 'direct', 1, null, true));
$check(!titoReturnApprovalAllowed('return', 'unknown', 1, null, true));
echo "Return approval policy: $checks checks passed\n";
