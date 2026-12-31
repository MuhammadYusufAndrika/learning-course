<?php

namespace App\Support\Api;

use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;

/** Membuat OpenAPI memuat format error dan kebutuhan login yang sebenarnya. */
class DescribeApiErrors
{
    private const array DESCRIPTIONS = [
        401 => 'Not signed in, or the token was rejected',
        402 => 'Not enough AI minutes',
        403 => 'Not allowed',
        404 => 'Not found',
        409 => 'Not possible in the current state',
        422 => 'Invalid input',
        429 => 'Too many attempts',
        503 => 'The AI tutor is not available right now',
    ];

    /** Error yang dilempar action, jadi tidak terbaca otomatis dari controller. */
    private const array EXTRA = [
        'auth.login' => [403],
        'auth.two-factor' => [401, 422, 429],
        'auth.refresh' => [401],
        'auth.password.reset' => [422],
        'lessons.complete' => [409],
        'exercises.start' => [409],
        'assessments.start' => [409],
        'assessment-attempts.save' => [409],
        'ai.sessions.store' => [402, 409, 429, 503],
        'ai.sessions.initialize' => [402, 409, 429, 503],
        'ai.sessions.transcript' => [409],
        'ai.sessions.destroy' => [409],
        'ai.sessions.evaluation' => [403],
        'ai.sessions.evaluation.retry' => [409],
        'api.subscription.checkout' => [404, 409, 503],
        'api.subscription.cancel' => [409],
        'api.payments.checkout' => [404, 409, 503],
        'api.payments.verify' => [503],
        'api.webhooks.midtrans' => [403, 503],
    ];

    public function __invoke(Operation $operation, RouteInfo $routeInfo): void
    {
        $route = $routeInfo->route;
        $protected = in_array('auth.api', $route->gatherMiddleware(), true);

        if (! $protected) {
            // Daftar kosong berarti publik, menimpa aturan bearer di tingkat dokumen.
            $operation->security = [];
            $operation->addSecurity([]);
        }

        $statuses = $protected ? [401, 403] : [];

        if ($route->parameterNames() !== []) {
            $statuses[] = 404;
        }

        foreach (self::EXTRA as $name => $extra) {
            if (str_ends_with((string) $route->getName(), $name)) {
                $statuses = [...$statuses, ...$extra];
            }
        }

        $kept = [];

        foreach ($operation->responses ?? [] as $response) {
            $code = (int) ($response instanceof Response ? $response->code : $response->resolve()->code);

            if ($code >= 400) {
                $statuses[] = $code;
            } else {
                $kept[] = $response;
            }
        }

        $statuses = array_unique($statuses);
        sort($statuses);

        $operation->responses = [
            ...$kept,
            ...array_map(fn (int $status): Response => Response::make($status)
                ->setDescription(self::DESCRIPTIONS[$status] ?? 'Error')
                ->setContent('application/json', Schema::fromType($this->errorBody())), $statuses),
        ];
    }

    private function errorBody(): ObjectType
    {
        $error = (new ObjectType)
            ->addProperty('code', new StringType)
            ->addProperty('message', new StringType)
            ->addProperty('details', new ObjectType)
            ->addProperty('request_id', new StringType)
            ->setRequired(['code', 'message', 'details', 'request_id']);

        return (new ObjectType)->addProperty('error', $error)->setRequired(['error']);
    }
}
