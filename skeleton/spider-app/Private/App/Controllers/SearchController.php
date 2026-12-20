<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Database\Query;
use Spider\Mvc\AbstractController;
use Spider\Validation\Validator;

class SearchController extends AbstractController
{
    public function __construct(private readonly Query $builder)
    {
    }

    public function index(ServerRequestInterface $req): ResponseInterface
    {
        $query = (string)($req->getQueryParams()['q'] ?? '');
        $results = [];

        if ($query !== '') {
            $results = $this->search($query);
        }

        return $this->render('search', [
            'results' => $results,
            'query'   => $query,
        ], 'layouts/main');
    }

    /** JSON counterpart of index(), for the /api/v1 pipeline — same search, validated input, no session/CSRF/HTML layout. */
    public function api(ServerRequestInterface $req): ResponseInterface
    {
        $data = (new Validator())->validate($req->getQueryParams(), ['q' => 'required|string|max:200']);

        return $this->json(['data' => $this->search($data['q'])]);
    }

    /** @return array<int, array<string, mixed>> */
    private function search(string $query): array
    {
        $term = '%' . $query . '%';

        return $this->builder->table('articles')
            ->whereGroup(static fn (Query $q) => $q->where('title', 'LIKE', $term)->orWhere('content', 'LIKE', $term))
            ->orderBy('id', 'DESC')
            ->get();
    }
}
