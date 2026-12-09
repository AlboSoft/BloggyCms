<?php

namespace archive\actions;

class Index extends ArchiveAction {

    public function execute() {
        try {
            $this->addBreadcrumb(LANG_ACTION_ARCHIVE_INDEX_BREADCRUMB_HOME, BASE_URL);
            $this->addBreadcrumb(LANG_ACTION_ARCHIVE_INDEX_BREADCRUMB_ARCHIVE);
            $this->setPageTitle(LANG_ACTION_ARCHIVE_INDEX_PAGE_TITLE);

            $archiveData = $this->postModel->getArchive();

            $postsByMonth = [];

            foreach ($archiveData as $archiveItem) {
                $year = $archiveItem['year'];
                $month = $archiveItem['month'];
                $posts = $this->postModel->getPostsByArchive($year, $month);
                $postsByMonth[$year][$month] = $posts;
            }

            $this->render('front/archive/archive', [
                'archiveData' => $archiveData,
                'postsByMonth' => $postsByMonth
            ]);

        } catch (\Exception $e) {
            $this->render('front/500', [], 500);
        }
    }
}