<?php

declare(strict_types=1);

namespace App\Controllers;

use Spider\Database\DB;
use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
use Spider\Mvc\AbstractController;

class SearchController extends AbstractController
{
    public function index(RequestInterface $req, ResponseInterface $res): void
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

            $results = DB::query($sql, [$term, $term])->fetchAll();
        }

        $this->render('search', [
            'results' => $results,
            'query'   => $query,
        ], 'layouts/main');
    }
}
