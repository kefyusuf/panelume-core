<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Panelume\Support\ColumnPreferenceRequestHandler;

class ColumnPreferenceController extends Controller
{
    public function __construct(
        private ?ColumnPreferenceRequestHandler $columnPreferenceRequestHandler = null,
    ) {
        $this->columnPreferenceRequestHandler ??= new ColumnPreferenceRequestHandler;
    }

    public function index(): JsonResponse
    {
        return $this->columnPreferenceRequestHandler->index(
            Auth::user(),
            request('resource'),
        );
    }

    public function store(): JsonResponse
    {
        return $this->columnPreferenceRequestHandler->store(
            Auth::user(),
            request('resource'),
            request('columns'),
            request('widths'),
        );
    }
}
