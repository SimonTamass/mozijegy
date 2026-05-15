<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class HealthController extends Controller
{
    public function show(Request $request, array $params): Response
    {
        return Response::json([
            'status' => 'ok',
            'app' => 'MoziJegy Pro',
            'time' => $this->now(),
        ]);
    }
}

