<?php

namespace posts\actions;

class FrontMy extends PostFrontAction {

    public function execute() {

        $userId = $this->checkAuthentication();

        $statusFilter = (string)($_GET['status'] ?? 'all');
        $allowedFilters = ['all', 'draft', 'pending', 'published', 'rejected'];

        if (!in_array($statusFilter, $allowedFilters, true)) {
            $statusFilter = 'all';
        }

        $allPosts = $this->postModel->getByUserId($userId);

        $counts = [
            'all' => count($allPosts),
            'draft' => 0,
            'pending' => 0,
            'published' => 0,
            'rejected' => 0,
        ];

        foreach ($allPosts as $item) {
            $status = $item['status'] ?? 'draft';
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        $posts = $statusFilter === 'all'
            ? $allPosts
            : array_values(array_filter($allPosts, function ($item) use ($statusFilter) {
                return ($item['status'] ?? 'draft') === $statusFilter;
            }));

        $this->addBreadcrumb(LANG_ACTION_POSTS_FRONT_BREADCRUMB_HOME, BASE_URL);
        $this->addBreadcrumb(LANG_ACTION_POSTS_FRONT_MY_TITLE);
        $this->setPageTitle(LANG_ACTION_POSTS_FRONT_MY_TITLE);

        $this->render('front/posts/my', [
            'title' => LANG_ACTION_POSTS_FRONT_MY_TITLE,
            'posts' => $posts,
            'counts' => $counts,
            'statusFilter' => $statusFilter,
            'canCreate' => class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canCreatePosts(),
            'canEditOwn' => class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canEditOwnPosts(),
            'canDeleteOwn' => class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canDeleteOwnPosts(),
            'csrfToken' => $this->csrfToken(),
        ]);
    }
}
