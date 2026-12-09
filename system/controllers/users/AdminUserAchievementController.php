<?php

class AdminUserAchievementController extends Controller {

    private $userModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->userModel = new UserModel($db);
    }

    public function indexAction() {
        $action = new \users\actions\achievements\AdminAchievementIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \users\actions\achievements\AdminAchievementCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \users\actions\achievements\AdminAchievementEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \users\actions\achievements\AdminAchievementDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function toggleAction($id) {
        $action = new \users\actions\achievements\AdminAchievementToggle($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function assignAction($userId) {
        $action = new \users\actions\achievements\AdminAchievementAssign($this->db, ['user_id' => $userId]);
        $action->setController($this);
        return $action->execute();
    }

    public function unassignAction($userId, $achievementId) {
        $action = new \users\actions\achievements\AdminAchievementUnassign($this->db, [
            'user_id' => $userId,
            'achievement_id' => $achievementId
        ]);
        $action->setController($this);
        return $action->execute();
    }

    public function quickAssignAction($userId) {
        $action = new \users\actions\achievements\AdminQuickAssignAchievement($this->db, ['user_id' => $userId]);
        $action->setController($this);
        return $action->execute();
    }

}