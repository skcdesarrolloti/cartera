<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;

final class HomeController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    header('Location: finanzas/dashboard', true, 302);
  }
}
