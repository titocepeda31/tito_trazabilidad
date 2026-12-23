<?php
declare(strict_types=1);

/**
 * Policy for issue #114. Pure decision only: callers must authenticate the actor,
 * load current permissions from the database and scope the sale/request to the
 * actor's business. Used by return_authorizations.php after those checks.
 */
function titoReturnApprovalPermission(string $operation, string $mode): ?string {
    return match ($operation . ':' . $mode) {
        'return:approve' => 'can_approve_returns',
        'cancel:approve' => 'can_approve_cancellations',
        'return:direct' => 'can_return_without_approval',
        'cancel:direct' => 'can_cancel_without_approval',
        default => null,
    };
}

function titoReturnApprovalAllowed(
    string $operation,
    string $mode,
    int $actorId,
    ?int $requesterId,
    bool $hasPermission
): bool {
    if (titoReturnApprovalPermission($operation, $mode) === null
        || !$hasPermission || $actorId <= 0) {
        return false;
    }
    // Approval never authorizes one's own request, even for administrators.
    // Direct operation is a separate path, not a way to approve a request.
    return $mode === 'approve'
        ? $requesterId !== null && $requesterId > 0 && $requesterId !== $actorId
        : $requesterId === null;
}
