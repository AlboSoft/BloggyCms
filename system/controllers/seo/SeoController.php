<?php

class SeoController extends Controller {

    private $seoModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->seoModel = new SeoModel($db);
    }

    public function adminIndexAction() {
        $action = new \seo\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminSettingsAction() {
        $action = new \seo\actions\AdminSettings($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminRobotsAction() {
        $action = new \seo\actions\AdminRobots($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminSitemapAction() {
        $action = new \seo\actions\AdminSitemap($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminRssAction() {
        $action = new \seo\actions\AdminRss($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminClearCacheAction() {
        $this->seoModel->clearCache();
        \Notification::success('Кэш SEO очищен');
        $this->redirect(ADMIN_URL . '/seo');
    }

    public function adminTestIndexNowAction() {
        $action = new \seo\actions\AdminTestIndexNow($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminProcessQueueAction() {
        $action = new \seo\actions\AdminProcessQueue($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function indexnowKeyAction($key) {
        $action = new \seo\actions\IndexNowKey($this->db, ['key' => $key]);
        $action->setController($this);
        return $action->execute();
    }

    public function sitemapAction() {
        $action = new \seo\actions\GenerateSitemap($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function robotsAction() {
        $action = new \seo\actions\GenerateRobots($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function rssAction() {
        $action = new \seo\actions\GenerateRss($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function rssCategoryAction($slug) {
        $action = new \seo\actions\GenerateRss($this->db, ['type' => 'category', 'slug' => $slug]);
        $action->setController($this);
        return $action->execute();
    }

    public function rssTagAction($slug) {
        $action = new \seo\actions\GenerateRss($this->db, ['type' => 'tag', 'slug' => $slug]);
        $action->setController($this);
        return $action->execute();
    }

    public function adminSchemaAction() {
        $action = new \seo\actions\AdminSchema($this->db);
        $action->setController($this);
        return $action->execute();
    }

}