<?php
declare(strict_types=1);

return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],

        ['name' => 'portfolio#index',   'url' => '/api/portfolios',            'verb' => 'GET'],
        ['name' => 'portfolio#create',  'url' => '/api/portfolios',            'verb' => 'POST'],
        ['name' => 'portfolio#destroy', 'url' => '/api/portfolios/{id}',       'verb' => 'DELETE'],

        ['name' => 'holding#all',       'url' => '/api/all-holdings',                            'verb' => 'GET'],
        ['name' => 'holding#index',     'url' => '/api/portfolios/{portfolioId}/holdings',       'verb' => 'GET'],
        ['name' => 'holding#create',    'url' => '/api/portfolios/{portfolioId}/holdings',       'verb' => 'POST'],
        ['name' => 'holding#update',    'url' => '/api/portfolios/{portfolioId}/holdings/{id}',  'verb' => 'PUT'],
        ['name' => 'holding#destroy',   'url' => '/api/portfolios/{portfolioId}/holdings/{id}',  'verb' => 'DELETE'],

        ['name' => 'price#index',       'url' => '/api/prices',                'verb' => 'GET'],

        ['name' => 'import#run',        'url' => '/api/import',                'verb' => 'POST'],
    ],
];
