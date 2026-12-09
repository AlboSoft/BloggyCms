<?php

class AdminPostBlockController extends Controller {

    public function adminIndexAction() {
        $action = new \postblocks\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($systemName = null) {
        $action = new \postblocks\actions\AdminEdit($this->db);
        $action->setController($this);
        $action->setSystemName($systemName);
        return $action->execute();
    }

    public function getSettingsFormAction() {
        $action = new \postblocks\actions\AdminGetSettingsForm($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function saveBlockAction() {
        $action = new \postblocks\actions\AdminSaveBlock($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function uploadBlockFilesAction() {
        $action = new \postblocks\actions\AdminUploadBlockFiles($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function getDefaultContentAction() {
        $action = new \postblocks\actions\AdminGetDefaultContent($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function getDefaultSettingsAction() {
        $action = new \postblocks\actions\AdminGetDefaultSettings($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function getTemplateAction() {
        $action = new \postblocks\actions\AdminGetTemplate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function saveBlockDataAction() {
        $action = new \postblocks\actions\AdminSaveBlockData($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function getPresetsAction() {
        $action = new \postblocks\actions\AdminGetPresets($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function saveSettingsAction() {
        $action = new \postblocks\actions\AdminSaveSettings($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function renderSampleAction() {
        $action = new \postblocks\actions\AdminRenderSample($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createPresetAction() {
        $action = new \postblocks\actions\AdminPresetCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function updatePresetAction() {
        $action = new \postblocks\actions\AdminPresetUpdate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function deletePresetAction() {
        $action = new \postblocks\actions\AdminPresetDelete($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminGetPreviewAction() {
        $action = new \postblocks\actions\AdminGetPreview($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminGetPreviewsAction() {
        $action = new \postblocks\actions\AdminGetPreviews($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function getBlockBlueprintAction() {
        $action = new \postblocks\actions\AdminGetBlockBlueprint($this->db);
        $action->setController($this);
        return $action->execute();
    }
}