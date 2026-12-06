<?php

function java_http_request(string $url, string $method = 'GET', array $headers = [], string $body = '', float $timeoutSeconds = 1.0) {
    $method = strtoupper(trim($method));
    if ($method === '') {
        $method = 'GET';
    }

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, (int)($timeoutSeconds * 1000));
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, (int)($timeoutSeconds * 1000));
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        if ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false || $code < 200 || $code >= 300) {
            return false;
        }

        return $resp;
    }

    $headerStr = '';
    foreach ($headers as $h) {
        $headerStr .= $h . "\r\n";
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => $method,
            'timeout' => $timeoutSeconds,
            'header' => $headerStr,
            'content' => $body,
        ],
    ]);

    return @file_get_contents($url, false, $ctx);
}

function java_seed_search_ids(string $query, string $sort = 'name', string $dir = 'asc', int $port = 8099): array {
    $query = trim($query);
    if ($query === '') {
        return [];
    }

    $sort = strtolower(trim($sort)) ?: 'name';
    $dir = strtolower(trim($dir)) === 'desc' ? 'desc' : 'asc';

    $url = 'http://127.0.0.1:' . $port . '/search?q=' . rawurlencode($query)
        . '&sort=' . rawurlencode($sort)
        . '&dir=' . rawurlencode($dir);

    $raw = java_http_request($url, 'GET', ['Accept: application/json'], '', 0.8);
    if ($raw === false || $raw === null) {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['ids']) || !is_array($data['ids'])) {
        return [];
    }

    return array_values(array_map('strval', $data['ids']));
}

function java_seed_search_ids_with_items(array $seeds, string $query, string $sort = 'name', string $dir = 'asc', int $port = 8099): array {
    $query = trim($query);
    if ($query === '') {
        return [];
    }

    $rows = [];
    foreach ($seeds as $item) {
        $id = isset($item['id']) ? (string)$item['id'] : '';
        $name = isset($item['name']) ? (string)$item['name'] : '';
        $category = isset($item['category_name']) ? (string)$item['category_name'] : '';
        $price = isset($item['price']) ? (string)(float)$item['price'] : '0';
        $stock = isset($item['stock_quantity']) ? (string)(int)$item['stock_quantity'] : '0';
        $rows[] = $id . "\t" . $name . "\t" . $category . "\t" . $price . "\t" . $stock;
    }

    $sort = strtolower(trim($sort)) ?: 'name';
    $dir = strtolower(trim($dir)) === 'desc' ? 'desc' : 'asc';

    $url = 'http://127.0.0.1:' . $port . '/search?q=' . rawurlencode($query)
        . '&sort=' . rawurlencode($sort)
        . '&dir=' . rawurlencode($dir);

    $body = implode("\n", $rows);
    $raw = java_http_request(
        $url,
        'POST',
        ['Content-Type: text/plain; charset=utf-8', 'Accept: application/json'],
        $body,
        0.9
    );
    if ($raw === false || $raw === null) {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['ids']) || !is_array($data['ids'])) {
        return [];
    }

    return array_values(array_map('strval', $data['ids']));
}

function php_seed_search_and_sort(array $seeds, string $query, string $sort = 'name', string $dir = 'asc'): array {
    $query = strtolower(trim($query));
    $sort = strtolower(trim($sort)) ?: 'name';
    $dir = strtolower(trim($dir)) === 'desc' ? 'desc' : 'asc';

    if ($query !== '') {
        $seeds = array_values(array_filter($seeds, function ($item) use ($query) {
            $name = isset($item['name']) ? strtolower((string)$item['name']) : '';
            $cat = isset($item['category_name']) ? strtolower((string)$item['category_name']) : '';
            return (strpos($name, $query) !== false) || (strpos($cat, $query) !== false);
        }));
    }

    usort($seeds, function ($a, $b) use ($sort, $dir) {
        $mult = $dir === 'desc' ? -1 : 1;

        if ($sort === 'price') {
            $av = isset($a['price']) ? (float)$a['price'] : 0.0;
            $bv = isset($b['price']) ? (float)$b['price'] : 0.0;
            return ($av <=> $bv) * $mult;
        }

        if ($sort === 'stock') {
            $av = isset($a['stock_quantity']) ? (int)$a['stock_quantity'] : 0;
            $bv = isset($b['stock_quantity']) ? (int)$b['stock_quantity'] : 0;
            return ($av <=> $bv) * $mult;
        }

        $an = isset($a['name']) ? strtolower((string)$a['name']) : '';
        $bn = isset($b['name']) ? strtolower((string)$b['name']) : '';
        return ($an <=> $bn) * $mult;
    });

    return $seeds;
}

function java_seed_suggest_with_items(array $seeds, string $query, int $limit = 10, int $port = 8099): array {
    $query = trim($query);
    if ($query === '') {
        return [];
    }

    $rows = [];
    foreach ($seeds as $item) {
        $id = isset($item['id']) ? (string)$item['id'] : '';
        $name = isset($item['name']) ? (string)$item['name'] : '';
        $category = isset($item['category_name']) ? (string)$item['category_name'] : '';
        $price = isset($item['price']) ? (string)(float)$item['price'] : '0';
        $stock = isset($item['stock_quantity']) ? (string)(int)$item['stock_quantity'] : '0';
        $rows[] = $id . "\t" . $name . "\t" . $category . "\t" . $price . "\t" . $stock;
    }

    $url = 'http://127.0.0.1:' . $port . '/suggest?q=' . rawurlencode($query)
        . '&limit=' . rawurlencode((string)$limit);

    $body = implode("\n", $rows);
    $raw = java_http_request(
        $url,
        'POST',
        ['Content-Type: text/plain; charset=utf-8', 'Accept: application/json'],
        $body,
        0.9
    );
    if ($raw === false || $raw === null) {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['texts']) || !is_array($data['texts'])) {
        return [];
    }

    $out = array_values(array_map('strval', $data['texts']));
    if (count($out) > $limit) {
        $out = array_slice($out, 0, $limit);
    }
    return $out;
}

function php_seed_suggest(array $seeds, string $query, int $limit = 10): array {
    $q = strtolower(trim($query));
    if ($q === '') return [];

    $scoreItems = [];
    foreach ($seeds as $item) {
        $name = isset($item['name']) ? (string)$item['name'] : '';
        $cat = isset($item['category_name']) ? (string)$item['category_name'] : '';
        $stock = isset($item['stock_quantity']) ? (int)$item['stock_quantity'] : 0;
        $nm = strtolower($name);
        $cm = strtolower($cat);
        $score = 0;
        if ($nm !== '') {
            if (strpos($nm, $q) === 0) {
                $score = 130 + ($stock > 0 ? 5 : 0);
                $scoreItems[] = [$name, $score];
            } elseif (strpos($nm, $q) !== false) {
                $score = 110 + ($stock > 0 ? 5 : 0);
                $scoreItems[] = [$name, $score];
            }
        }
        if ($cm !== '') {
            if (strpos($cm, $q) === 0) {
                $scoreItems[] = [$cat, 80];
            } elseif (strpos($cm, $q) !== false) {
                $scoreItems[] = [$cat, 60];
            }
        }
    }
    usort($scoreItems, function ($a, $b) {
        if ($a[1] === $b[1]) return strcasecmp($a[0], $b[0]);
        return $b[1] <=> $a[1];
    });
    $seen = [];
    $out = [];
    foreach ($scoreItems as $row) {
        $t = $row[0];
        $k = strtolower($t);
        if (!isset($seen[$k])) {
            $out[] = $t;
            $seen[$k] = 1;
        }
        if (count($out) >= $limit) break;
    }
    return $out;
}
