<?php
/**
 * Offline Opinet XML contract preparation. NOT loaded by gas-station.php.
 * No transport, credentials, cache, hooks, HTML, or WordPress writes here.
 * Official detail pages apiId=2/4/5/6 checked 2026-10-23; live verification pending.
 */
namespace Nalkkul\Gas;

if (!defined('ABSPATH')) { http_response_code(404); exit; }

final class ContractError extends \RuntimeException {}

final class Contract {
    private const PRODUCTS = ['B027', 'D047', 'B034'];

    private static function fail(): never {
        // Never include a provider body, request URL, credential, or rejected value.
        throw new ContractError('유가 응답의 형식·값·조회 조건을 확인하지 못했습니다.');
    }

    /** Documented XML only, not a guessed JSON envelope. No external entities. */
    public static function xml(int $httpStatus, string $body): array {
        if ($httpStatus !== 200 || $body === '' || strlen($body) > 1048576 ||
            preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i', $body)) self::fail();
        $before = libxml_use_internal_errors(true);
        try {
            $doc = new \DOMDocument();
            if (!$doc->loadXML($body, LIBXML_NONET) || $doc->doctype !== null || $doc->documentElement?->tagName !== 'RESULT') self::fail();
            $root = $doc->documentElement;
            if ($root->hasAttributes() || $root->namespaceURI !== null) self::fail();
            $rows = [];
            foreach ($root->childNodes as $node) {
                if ($node instanceof \DOMText && trim($node->textContent) === '') continue;
                if (!$node instanceof \DOMElement || $node->tagName !== 'OIL' || $node->hasAttributes() || $node->namespaceURI !== null) self::fail();
                $row = [];
                foreach ($node->childNodes as $field) {
                    if ($field instanceof \DOMText && trim($field->textContent) === '') continue;
                    if (!$field instanceof \DOMElement || $field->hasAttributes() || $field->namespaceURI !== null ||
                        !preg_match('/^[A-Z][A-Z0-9_]{0,49}$/D', $field->tagName) || array_key_exists($field->tagName, $row)) self::fail();
                    foreach ($field->childNodes as $value) {
                        if (!$value instanceof \DOMText && !$value instanceof \DOMCdataSection) self::fail();
                    }
                    $row[$field->tagName] = trim($field->textContent);
                }
                if (!$row || count($rows) >= 1000) self::fail();
                $rows[] = $row;
            }
            return $rows;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($before);
        }
    }

    /** Exact hundredths of won/L. Null means unknown/invalid, NEVER zero-price. */
    public static function price($value): ?int {
        if (is_int($value)) $value = (string) $value;
        if (!is_string($value) || !preg_match('/^(0|[1-9]\d{0,5})(?:\.(\d{1,2}))?$/D', $value, $m)) return null;
        $n = ((int) $m[1]) * 100 + (int) str_pad($m[2] ?? '', 2, '0');
        return $n > 0 ? $n : null;
    }

    private static function change($value): ?int {
        if ($value === null || $value === '') return null;
        if (is_int($value)) $value = (string) $value;
        if (!is_string($value) || !preg_match('/^([+-]?)(0|[1-9]\d{0,5})(?:\.(\d{1,2}))?$/D', $value, $m)) self::fail();
        return ($m[1] === '-' ? -1 : 1) * (((int) $m[2]) * 100 + (int) str_pad($m[3] ?? '', 2, '0'));
    }

    private static function text($value, int $max): string {
        if (!is_string($value) || $value === '' || trim($value) !== $value ||
            !preg_match('//u', $value) || mb_strlen($value, 'UTF-8') > $max || preg_match('/[\x00-\x1f\x7f<>]/u', $value)) self::fail();
        return $value;
    }

    private static function product($product): string {
        if (!in_array($product, self::PRODUCTS, true)) self::fail();
        return $product;
    }

    private static function receipt(int $receivedAt): void {
        if ($receivedAt < 1 || $receivedAt > 253402268399) self::fail();
    }

    private static function rowPrice(array $row): int {
        $p = self::price($row['PRICE'] ?? null);
        if ($p === null) self::fail();
        return $p;
    }

    /** Source-owned pairs, deliberately no fixed administrative names/count. */
    public static function regions(array $rows): array {
        if (!array_is_list($rows) || !$rows || count($rows) > 99) self::fail();
        $regions = []; $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) self::fail();
            $code = $row['AREA_CD'] ?? null;
            if (!is_string($code) || !preg_match('/^(?!00)\d{2}$/D', $code) || isset($seen[$code])) self::fail();
            $seen[$code] = true;
            $regions[] = ['code' => $code, 'name' => self::text($row['AREA_NM'] ?? null, 60)];
        }
        usort($regions, static fn($a, $b) => strcmp($a['code'], $b['code']));
        return $regions;
    }

    private static function checkedRegions(array $regions): array {
        if (!array_is_list($regions)) self::fail();
        $rows = [];
        foreach ($regions as $region) {
            if (!is_array($region)) self::fail();
            $rows[] = ['AREA_CD' => $region['code'] ?? null, 'AREA_NM' => $region['name'] ?? null];
        }
        return self::regions($rows);
    }

    /** An empty area explicitly means national; never silently default to Seoul. */
    public static function query($product, $area, $limit, array $regions): array {
        self::product($product);
        $regions = self::checkedRegions($regions);
        if (!is_string($area) || ($area !== '' && !in_array($area, array_column($regions, 'code'), true))) self::fail();
        if (is_string($limit) && preg_match('/^(?:[1-9]|1\d|20)$/D', $limit)) $limit = (int) $limit;
        if (!is_int($limit) || $limit < 1 || $limit > 20) self::fail();
        return ['product' => $product, 'area' => $area, 'limit' => $limit];
    }

    private static function rows(array $rows): void {
        if (!array_is_list($rows) || count($rows) > 1000) self::fail();
        foreach ($rows as $row) if (!is_array($row)) self::fail();
    }

    /** Separate official national statistic; never an average of region averages. */
    public static function national(array $rows, $product, int $receivedAt): array {
        self::product($product); self::receipt($receivedAt); self::rows($rows);
        $matches = array_values(array_filter($rows, static fn($r) => ($r['PRODCD'] ?? null) === $product));
        if (count($matches) !== 1) self::fail();
        $row = $matches[0]; $date = $row['TRADE_DT'] ?? null;
        if (!is_string($date) || !preg_match('/^\d{8}$/D', $date) ||
            !checkdate((int) substr($date,4,2), (int) substr($date,6,2), (int) substr($date,0,4))) self::fail();
        $tz = new \DateTimeZone('Asia/Seoul');
        $parsed = \DateTimeImmutable::createFromFormat('!Ymd', $date, $tz);
        $received = (new \DateTimeImmutable('@'.$receivedAt))->setTimezone($tz);
        if (!$parsed || $parsed->format('Ymd') !== $date || $date > $received->format('Ymd')) self::fail();
        return ['scope' => 'national', 'product' => $product, 'priceHundredths' => self::rowPrice($row),
            'changeHundredths' => self::change($row['DIFF'] ?? null), 'sourceDate' => $parsed->format('Y-m-d'),
            'sourceTime' => null, 'receivedAt' => $receivedAt];
    }

    /** Partial sets carry coverage, not an invented nationwide statistic. */
    public static function regional(array $rows, array $query, array $regions, int $receivedAt): array {
        $query = self::query($query['product'] ?? null, $query['area'] ?? null, $query['limit'] ?? null, $regions);
        $regions = self::checkedRegions($regions); self::rows($rows); self::receipt($receivedAt);
        $expected = array_values(array_filter($regions, static fn($r) => $query['area'] === '' || $r['code'] === $query['area']));
        $items = []; $seen = [];
        foreach ($rows as $row) {
            $code = $row['SIDOCD'] ?? null;
            $index = is_string($code) ? array_search($code, array_column($expected, 'code'), true) : false;
            if ($index === false || isset($seen[$code]) || ($row['SIDONM'] ?? null) !== $expected[$index]['name'] ||
                ($row['PRODCD'] ?? null) !== $query['product']) self::fail();
            $seen[$code] = true;
            $items[] = ['code' => $code, 'name' => $expected[$index]['name'], 'priceHundredths' => self::rowPrice($row),
                'changeHundredths' => self::change($row['DIFF'] ?? null)];
        }
        usort($items, static fn($a, $b) => strcmp($a['code'], $b['code']));
        return ['scope' => 'regional', 'query' => $query, 'items' => $items, 'expectedCount' => count($expected),
            'returnedCount' => count($items), 'complete' => count($items) === count($expected),
            'sourceDate' => null, 'sourceTime' => null, 'receivedAt' => $receivedAt];
    }

    /** No guessed station identity, zero-price, observation time, or address region. */
    public static function lowest(array $rows, array $query, array $regions, int $receivedAt): array {
        $query = self::query($query['product'] ?? null, $query['area'] ?? null, $query['limit'] ?? null, $regions);
        self::rows($rows); self::receipt($receivedAt);
        if (count($rows) > $query['limit']) self::fail();
        $items = []; $seen = [];
        foreach ($rows as $row) {
            $id = $row['UNI_ID'] ?? null;
            if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $id) || isset($seen[$id]) ||
                (isset($row['PRODCD']) && $row['PRODCD'] !== $query['product'])) self::fail();
            $seen[$id] = true;
            $a = $row['POLL_DIV_CD'] ?? null; $b = $row['POLL_DIV_CO'] ?? null;
            if ($a !== null && $b !== null && $a !== $b) self::fail();
            $brand = $a ?? $b;
            if ($brand !== null && $brand !== '') $brand = self::text($brand, 20); else $brand = null;
            $address = $row['NEW_ADR'] ?? null;
            if ($address === null || $address === '') $address = $row['VAN_ADR'] ?? null;
            if ($address !== null && $address !== '') $address = self::text($address, 500); else $address = null;
            $items[] = ['id' => $id, 'name' => self::text($row['OS_NM'] ?? null, 300), 'brandCode' => $brand,
                'address' => $address, 'priceHundredths' => self::rowPrice($row)];
        }
        usort($items, static fn($a, $b) => ($a['priceHundredths'] <=> $b['priceHundredths']) ?: strcmp($a['id'], $b['id']));
        return ['scope' => 'provider-top-limit', 'query' => $query, 'items' => $items, 'returnedCount' => count($items),
            'totalStations' => null, 'stationRegionVerification' => 'query-only',
            'sourceDate' => null, 'sourceTime' => null, 'receivedAt' => $receivedAt];
    }
}
