<?php

namespace App\Controllers;

use Spider\Mvc\AbstractController;
use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
use Spider\Database\DB;

class SearchController extends AbstractController
{
    public function index(RequestInterface $req, ResponseInterface $res): void
    {
        // Получаем GET параметр 'q'
        $query = $req->getQueryParams()['q'] ?? '';
        $results = [];

        if (!empty($query)) {
            // Используем сырой SQL, так как нам нужен оператор OR и LIKE
            $sql = "SELECT * FROM articles 
                    WHERE title LIKE ? OR content LIKE ? 
                    ORDER BY id DESC";

            $term = '%' . $query . '%';

            // Выполняем запрос и забираем массив
            $results = DB::query($sql, [$term, $term])->fetchAll();
        }

        // Рендерим шаблон search.php, оборачивая его в layouts/main.php
        $this->render('search', [
            'results' => $results,
            'query'   => $query
        ], 'layouts/main');
    }
}
