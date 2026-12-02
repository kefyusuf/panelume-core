<?php

declare(strict_types=1);

namespace Panelume\Access;

use Illuminate\Http\Request;
use Panelume\Panel\Panel;
use Symfony\Component\HttpFoundation\Response;

interface PanelAccessResponsePort
{
    public function respond(Request $request, Panel $panel, PanelAccessDecision $decision): Response;
}
