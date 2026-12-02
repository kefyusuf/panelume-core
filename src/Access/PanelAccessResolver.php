<?php

declare(strict_types=1);

namespace Panelume\Access;

use Closure;
use Panelume\Panel\Panel;

final class PanelAccessResolver
{
    /**
     * @param  Closure(?object, PanelOperation): bool  $operationAuthorizer
     */
    public function resolve(
        PanelAuthenticationResult $authentication,
        Panel $panel,
        PanelOperation $operation,
        PanelAccessPolicy $panelPolicy,
        bool $publicCapable,
        bool $publicEnabled,
        Closure $operationAuthorizer,
    ): PanelAccessDecision {
        $actor = $authentication->actor();

        if ($authentication->isTerminalExplicitFailure()) {
            return PanelAccessDecision::authenticationRequired(
                'explicit_credential_'.$authentication->credentialState(),
            );
        }

        if (! $authentication->isAuthenticated()) {
            if (! $authentication->isPublicEligible()) {
                return PanelAccessDecision::authenticationRequired('credential_state_not_admissible');
            }

            if (! $publicCapable || ! $publicEnabled) {
                return PanelAccessDecision::authenticationRequired('credential_missing');
            }

            $actor = null;
        } elseif ($actor === null) {
            return PanelAccessDecision::authenticationRequired('authenticated_actor_missing');
        } elseif (! $panelPolicy->allows($actor, $panel)) {
            return PanelAccessDecision::panelAccessDenied('panel_policy_denied');
        }

        if ($operationAuthorizer($actor, $operation) !== true) {
            return PanelAccessDecision::operationForbidden('operation_policy_denied');
        }

        return PanelAccessDecision::allow(
            $actor,
            $actor === null ? 'public_operation_admitted' : 'authenticated_operation_admitted',
        );
    }
}
