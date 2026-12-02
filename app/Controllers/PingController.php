<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;

final class PingController
{
    public function __construct(private Request $request)
    {
    }

    public function handle(): void
    {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            [
                'status' => 'ok',
                'method' => $this->request->method(),
                'path' => $this->request->path(),
                'timestamp' => date('c'),
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }
}

