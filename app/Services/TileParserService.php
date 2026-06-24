<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\DomCrawler\Crawler;

class TileParserService
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 15,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'it-IT,it;q=0.9,en;q=0.8',
            ],
        ]);
    }

    public function getPrice(string $factory, string $collection, string $article): ?float
    {
        $url = "https://tile.expert/it/tile/{$factory}/{$collection}/a/{$article}";

        try {
            $response = $this->client->get($url);
            $html = (string) $response->getBody();
        } catch (GuzzleException $e) {
            throw new \RuntimeException('Failed to fetch tile page: ' . $e->getMessage());
        }

        $crawler = new Crawler($html);

        $selectors = [
            '.price-value',
            '.product-price',
            '[class*="price"]',
            '.price',
            'span[itemprop="price"]',
        ];

        foreach ($selectors as $selector) {
            try {
                $node = $crawler->filter($selector)->first();
                if ($node->count() > 0) {
                    $text = $node->text();
                    if ($price = $this->extractPrice($text)) {
                        return $price;
                    }
                }
            } catch (\Exception) {
                continue;
            }
        }

        preg_match('/(\d+[.,]\d{2})\s*€/', $html, $matches);
        if (!empty($matches[1])) {
            return (float) str_replace(',', '.', $matches[1]);
        }

        return null;
    }

    private function extractPrice(string $text): ?float
    {
        $text = preg_replace('/[^\d.,]/', '', $text);
        $text = str_replace(',', '.', $text);

        if (is_numeric($text) && (float) $text > 0) {
            return (float) $text;
        }

        return null;
    }
}
