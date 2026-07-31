<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Database\DatabaseInterface;
use Spider\Mvc\AbstractController;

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
            // LIKE across two columns needs OR, which the query builder does
            // not express yet, so this goes through the raw parameterized path.
            $sql = 'SELECT * FROM articles
                    WHERE title LIKE ? OR content LIKE ?
                    ORDER BY id DESC';

            $term = '%' . $query . '%';

            $results = $this->db->query($sql, [$term, $term])->fetchAll();
        }

        return $this->render('search', [
            'results' => $results,
            'query'   => $query,
        ], 'layouts/main');
    }
}
