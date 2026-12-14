<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Response;
use Helpers\Upload;
use PDO;

final class LandingController
{
    public static function show(): void
    {
        Response::success(self::loadPayload(true), 'اطلاعات صفحه‌ی اصلی');
    }

    public static function adminShow(): void
    {
        Response::success(self::loadPayload(false), 'اطلاعات کامل صفحه‌ی اصلی');
    }

    public static function sitemap(): void
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $baseUrl = $scheme . '://' . $host;
        $rows = Database::connection()
            ->query(
                'SELECT content_id, slug, published_at, created_at
                 FROM new_content
                 WHERE is_published = 1
                 ORDER BY created_at DESC, content_id DESC
                 LIMIT 50'
            )
            ->fetchAll(PDO::FETCH_ASSOC);

        $latest = date('Y-m-d');
        $urls = [
            "  <url>\n    <loc>" . htmlspecialchars($baseUrl . '/', ENT_XML1, 'UTF-8') . "</loc>\n    <lastmod>{$latest}</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>1.0</priority>\n  </url>",
        ];

        foreach ($rows as $row) {
            $slug = trim((string) ($row['slug'] ?? ''));
            $rawDate = (string) ($row['published_at'] ?: $row['created_at'] ?: 'now');
            $timestamp = strtotime($rawDate);
            $lastmod = $timestamp !== false ? date('Y-m-d', $timestamp) : $latest;
            $location = $baseUrl . '/' . ($slug !== '' ? '?article=' . rawurlencode($slug) : '');
            $urls[] = "  <url>\n    <loc>" . htmlspecialchars($location, ENT_XML1, 'UTF-8') . "</loc>\n    <lastmod>{$lastmod}</lastmod>\n    <changefreq>monthly</changefreq>\n    <priority>0.7</priority>\n  </url>";
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            . implode("\n", $urls) . "\n"
            . "</urlset>\n";

        Response::xml($xml);
    }

    private static function loadPayload(bool $onlyPublished): array
    {
        $pdo = Database::connection();
        $info = $pdo
            ->query('SELECT about, phone, email, address FROM info ORDER BY info_id LIMIT 1')
            ->fetch();

        $slidesSql = 'SELECT slide_id, title, description, alt_text, badge, img_url, is_active FROM slide_shows'
            . ($onlyPublished ? ' WHERE is_active = 1' : '')
            . ' ORDER BY slide_id';
        $slides = $pdo->query($slidesSql)->fetchAll();
        foreach ($slides as &$slide) {
            $slide['img_url'] = Upload::publicPath($slide['img_url'] ?? null);
            $slide['is_active'] = (int) ($slide['is_active'] ?? 1) === 1;
        }
        unset($slide);

        $contentsSql = 'SELECT content_id, slug, title, category, excerpt, excerpt_mode, description, body_json, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at FROM new_content'
            . ($onlyPublished ? ' WHERE is_published = 1' : '')
            . ' ORDER BY COALESCE(published_at, created_at) DESC, content_id DESC'
            . ($onlyPublished ? ' LIMIT 20' : '');
        $contents = $pdo->query($contentsSql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($contents as &$content) {
            $content['img_url'] = Upload::publicPath($content['img_url'] ?? null);
            $content['is_published'] = (int) ($content['is_published'] ?? 1) === 1;
        }
        unset($content);

        $professorsSql = 'SELECT professor_id, teacher_id, name, skill, about, img_url, is_active FROM professors'
            . ($onlyPublished ? ' WHERE is_active = 1' : '')
            . ' ORDER BY professor_id';
        $professors = $pdo->query($professorsSql)->fetchAll();
        foreach ($professors as &$professor) {
            $professor['img_url'] = Upload::publicPath($professor['img_url'] ?? null);
            $professor['is_active'] = (int) ($professor['is_active'] ?? 1) === 1;
        }
        unset($professor);

        $statistics = $pdo
            ->query('SELECT statistic_id AS id, title, value FROM statistics ORDER BY statistic_id')
            ->fetchAll();

        return [
            'info' => $info === false ? null : $info,
            'slides' => $slides,
            'contents' => $contents,
            'professors' => $professors,
            'statistics' => $statistics,
        ];
    }
}
