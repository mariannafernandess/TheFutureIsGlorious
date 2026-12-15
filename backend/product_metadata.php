<?php

require_once __DIR__ . '/helpers.php';
startSession();

header('Content-Type: application/json; charset=utf-8');

if (!currentUser()) {
    http_response_code(401);
    echo json_encode(['error' => 'Faca login novamente.']);
    exit;
}

verifyCsrf();
$url = trim($_POST['url'] ?? '');

function safePublicUrl(string $url): ?string
{
    $parts = parse_url($url);
    if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
        return null;
    }

    $host = strtolower(rtrim($parts['host'] ?? '', '.'));
    if ($host === '') {
        return null;
    }

    if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
        return null;
    }

    $addresses = filter_var($host, FILTER_VALIDATE_IP)
        ? [$host]
        : (gethostbynamel($host) ?: []);

    foreach ($addresses as $address) {
        $packed = @inet_pton($address);
        if ($packed === false) {
            continue;
        }

        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }
    }

    if (!$addresses) {
        return null;
    }

    return $url;
}

function absoluteUrl(string $url, string $baseUrl): string
{
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }

    if (str_starts_with($url, '//')) {
        $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
        return $scheme . ':' . $url;
    }

    $base = parse_url($baseUrl);
    $root = ($base['scheme'] ?? 'https') . '://' . ($base['host'] ?? '');

    if (str_starts_with($url, '/')) {
        return $root . $url;
    }

    $path = $base['path'] ?? '/';
    $directory = preg_replace('#[^/]*$#', '', $path);

    return $root . $directory . $url;
}

function metaValue(array $tags, array $names): ?string
{
    foreach ($names as $name) {
        foreach ($tags as $tag) {
            $key = strtolower($tag['property'] ?? $tag['name'] ?? '');
            if ($key === strtolower($name) && trim($tag['content'] ?? '') !== '') {
                return trim($tag['content']);
            }
        }
    }

    return null;
}

$html = '';
$finalUrl = safePublicUrl($url);

if (!$finalUrl) {
    http_response_code(400);
    echo json_encode(['error' => 'Informe um link publico valido.']);
    exit;
}

for ($redirectCount = 0; $redirectCount < 5; $redirectCount++) {
    $ch = curl_init($finalUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_MAXFILESIZE => 2 * 1024 * 1024,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; TheFutureIsGlorious/1.0)',
        CURLOPT_HTTPHEADER => [
            'Accept: text/html,application/xhtml+xml',
            'Accept-Language: pt-BR,pt;q=0.9,en;q=0.8',
        ],
        CURLOPT_HEADER => true,
    ]);

    $response = curl_exec($ch);
    if ($response === false) {
        break;
    }

    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    $html = substr($response, $headerSize);
    curl_close($ch);

    if ($status >= 300 && $status < 400) {
        if (preg_match('/^location:\s*(.+)$/mi', $headers, $match)) {
            $nextUrl = absoluteUrl(trim($match[1]), $finalUrl);
            $finalUrl = safePublicUrl($nextUrl);
            if (!$finalUrl) {
                break;
            }
            continue;
        }
    }

    if ($status >= 200 && $status < 300) {
        break;
    }

    $html = '';
    break;
}

if ($html === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Nao foi possivel ler os dados deste link.']);
    exit;
}

$tags = [];
$title = null;
$description = null;
$image = null;
$price = null;
$store = null;

libxml_use_internal_errors(true);
$document = new DOMDocument();
$document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
$xpath = new DOMXPath($document);

foreach ($xpath->query('//meta') ?: [] as $meta) {
    $tag = [];
    foreach (['property', 'name', 'content'] as $attribute) {
        $tag[$attribute] = $meta->getAttribute($attribute);
    }
    $tags[] = $tag;
}

$title = metaValue($tags, ['og:title', 'twitter:title']);
$description = metaValue($tags, ['og:description', 'twitter:description', 'description']);
$image = metaValue($tags, ['og:image', 'twitter:image', 'twitter:image:src']);
$price = metaValue($tags, [
    'product:price:amount',
    'og:price:amount',
    'twitter:data1',
]);
$store = metaValue($tags, ['og:site_name', 'application-name']);

foreach ($xpath->query('//title') ?: [] as $titleNode) {
    if ($title === null) {
        $title = trim($titleNode->textContent);
    }
}

foreach ($xpath->query('//script[@type="application/ld+json"]') ?: [] as $script) {
    $json = json_decode($script->textContent, true);
    $items = isset($json['@graph']) ? $json['@graph'] : [$json];

    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $itemType = is_array($item['@type'] ?? null) ? implode(' ', $item['@type']) : (string) ($item['@type'] ?? '');

        if (stripos($itemType, 'Product') !== false || isset($item['offers'])) {
            $title = $title ?: ($item['name'] ?? null);
            $image = $image ?: ($item['image']['url'] ?? $item['image'][0] ?? $item['image'] ?? null);

            $offers = $item['offers'] ?? null;
            if (is_array($offers)) {
                $offers = $offers[0] ?? $offers;
                $price = $price ?: ($offers['price'] ?? null);
            }
        }
    }
}

if ($image) {
    $image = absoluteUrl($image, $finalUrl);
}

$host = strtolower(parse_url($finalUrl, PHP_URL_HOST) ?: '');
$hostStoreNames = [
    'mercadolivre.com.br' => 'Mercado Livre',
    'mercadolibre.com' => 'Mercado Livre',
    'shopee.com.br' => 'Shopee',
    'shein.com.br' => 'SHEIN',
];

foreach ($hostStoreNames as $domain => $name) {
    if (str_ends_with($host, $domain)) {
        $store = $name;
        break;
    }
}

if ($price !== null) {
    $numericPrice = preg_replace('/[^0-9,.]/', '', (string) $price);
    $numericPrice = str_replace('.', '', $numericPrice);
    $numericPrice = str_replace(',', '.', $numericPrice);
    $price = is_numeric($numericPrice) ? (float) $numericPrice : null;
}

echo json_encode([
    'name' => $title,
    'store' => $store,
    'price' => $price,
    'image_url' => $image,
    'url' => $finalUrl,
], JSON_UNESCAPED_UNICODE);
