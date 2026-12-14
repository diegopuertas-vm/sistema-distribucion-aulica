<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Repositories\CatalogRepository;
final class CatalogController
{
    public function __construct(private CatalogRepository $repo)
    {
    }
    public function handle(string $route, int $periodo): ?array
    {
        return match ($route) { 'periodos' => $this->repo->periodos(), 'aulas' => $this->repo->aulas(), 'encuentros' => $this->repo->encuentros($periodo), 'contexto' => $this->repo->detalle($periodo), default => null};
    }
}