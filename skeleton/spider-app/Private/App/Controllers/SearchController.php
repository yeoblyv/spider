<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Database\DatabaseInterface;
use Spider\Mvc\AbstractController;
use Spider\Validation\Validator;

class SearchController extends AbstractController
{
    public function __construct(private readonly DatabaseInterface $db)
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
        // LIKE across two columns needs OR, which the query builder does
        // not express yet, so this goes through the raw parameterized path.
        $sql = 'SELECT * FROM articles
                WHERE title LIKE ? OR content LIKE ?
                ORDER BY id DESC';

        $term = '%' . $query . '%';

        return $this->db->query($sql, [$term, $term])->fetchAll();
    }
}
