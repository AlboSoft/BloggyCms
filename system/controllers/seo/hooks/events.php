<?php

function regenerate_seo_files($data = []) {
    try {
        $db = Database::getInstance();
        $seoModel = new SeoModel($db);

        $sitemapSettings = $seoModel->getSitemapSettings();
        $rssSettings = $seoModel->getRssSettings();

        $rootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname(dirname(dirname(dirname(__DIR__))));

        if ($sitemapSettings['enabled']) {
            $sitemap = $seoModel->generateSitemap();
            if (!empty($sitemap)) {
                $sitemapPath = $rootPath . '/sitemap.xml';
                file_put_contents($sitemapPath, $sitemap);
            }
        }

        if ($rssSettings['enabled']) {
            $rss = $seoModel->generateRss();
            if (!empty($rss)) {
                $rssPath = $rootPath . '/rss.xml';
                file_put_contents($rssPath, $rss);
            }
        }

        $seoModel->clearCache();

    } catch (Exception $e) {}
}

Event::listen('post.created', function($data) {
    regenerate_seo_files($data);

    if (isset($data['url'])) {
        $db = Database::getInstance();
        $seoModel = new SeoModel($db);
        $seoModel->onContentChange($data['url'], 'post', $data['id'] ?? 0);
    }
}, 10, 1);

Event::listen('post.updated', function($data) {
    regenerate_seo_files($data);

    if (isset($data['url'])) {
        $db = Database::getInstance();
        $seoModel = new SeoModel($db);
        $seoModel->onContentChange($data['url'], 'post', $data['id'] ?? 0);
    }
}, 10, 1);

Event::listen('post.deleted', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('post.status_changed', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('page.created', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('page.updated', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('page.deleted', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('category.created', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('category.updated', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('category.deleted', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('tag.created', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('tag.updated', function($data) {
    regenerate_seo_files($data);
}, 10, 1);

Event::listen('tag.deleted', function($data) {
    regenerate_seo_files($data);
}, 10, 1);