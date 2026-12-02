<?php

declare(strict_types=1);

namespace Panelume\Access;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use LogicException;

final readonly class AccessProblem
{
    private const BASE_URI = 'https://github.com/kefyusuf/fastpanel/blob/main/docs/problems/';

    /**
     * @param  array<string, mixed>  $extensions
     */
    private function __construct(
        public string $type,
        public string $title,
        public int $status,
        public string $detail,
        public string $code,
        private array $extensions = [],
    ) {}

    public static function fromDecision(PanelAccessDecision $decision): self
    {
        return match ($decision->outcome()) {
            'authentication_required' => new self(
                self::BASE_URI.'authentication-required.md',
                'Authentication required',
                401,
                'Authentication is required to access this panel.',
                'FP_AUTHENTICATION_REQUIRED',
            ),
            'panel_access_denied' => new self(
                self::BASE_URI.'panel-access-denied.md',
                'Panel access denied',
                403,
                'You do not have access to this panel.',
                'FP_PANEL_ACCESS_DENIED',
            ),
            'operation_forbidden' => self::operationForbidden(),
            default => throw new LogicException('Allowed or unknown access decisions cannot become access problems.'),
        };
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    public static function validationFailed(array $errors, ?string $detail = null): self
    {
        return new self(
            self::BASE_URI.'validation-failed.md',
            'Validation failed',
            422,
            $detail ?? 'The given data was invalid.',
            'FP_VALIDATION_FAILED',
            $errors === [] ? [] : ['errors' => $errors],
        );
    }

    /**
     * @param  array<string, mixed>  $current
     */
    public static function stateConflict(array $current): self
    {
        return new self(
            self::BASE_URI.'state-conflict.md',
            'State conflict',
            409,
            'This record changed state before the operation was applied.',
            'FP_STATE_CONFLICT',
            $current === [] ? [] : ['current' => $current],
        );
    }

    public static function operationForbidden(): self
    {
        return new self(
            self::BASE_URI.'operation-forbidden.md',
            'Operation forbidden',
            403,
            'You are not allowed to perform this operation.',
            'FP_OPERATION_FORBIDDEN',
        );
    }

    public static function unsupportedSchemaVersion(string $version): self
    {
        return new self(
            self::BASE_URI.'unsupported-schema-version.md',
            'Unsupported schema version',
            400,
            "Unsupported Panelume schema version [{$version}].",
            'FP_UNSUPPORTED_SCHEMA_VERSION',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(string $requestId): array
    {
        return array_merge(
            [
                'type' => $this->type,
                'title' => $this->title,
                'status' => $this->status,
                'detail' => $this->detail,
                'code' => $this->code,
                'request_id' => $requestId,
                'message' => $this->detail,
            ],
            $this->extensions,
        );
    }

    public function toResponse(string $requestId): JsonResponse
    {
        Log::notice('fastpanel.operation.rejected', [
            'request_id' => $requestId,
            'code' => $this->code,
            'status' => $this->status,
        ]);

        return new JsonResponse(
            $this->toArray($requestId),
            $this->status,
            [
                'Content-Type' => 'application/problem+json',
                'X-Request-ID' => $requestId,
            ],
        );
    }
}
