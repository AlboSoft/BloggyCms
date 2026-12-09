<?php

class AuthHelper {

    private static $permissionManager = null;

    public static function init() {
        if (!self::$permissionManager && isset($GLOBALS['db'])) {
            self::$permissionManager = new PermissionManager($GLOBALS['db']);
        }
    }

    public static function can($permissionKey) {
        self::init();

        if (Auth::isAdmin()) {
            return true;
        }

        if (!Auth::isLoggedIn()) {
            return false;
        }

        if (self::$permissionManager) {
            return self::$permissionManager->userCan($permissionKey);
        }

        return false;
    }

    public static function canAddComment($postId = null) {
        return self::can('comment_add');
    }

    public static function canAddCommentWithoutModeration($postId = null) {
        return self::can('comment_add_no_moderations');
    }

    public static function canEditComment($commentUserId = null) {
        $currentUserId = Auth::getUserId();

        if (Auth::isAdmin()) {
            return true;
        }

        if (self::can('comment_edit_no_moderations')) {
            return $currentUserId && $commentUserId && $currentUserId == $commentUserId;
        }

        if (self::can('comment_edit')) {
            return $currentUserId && $commentUserId && $currentUserId == $commentUserId;
        }

        return false;
    }

    public static function canDeleteComment($commentUserId = null) {
        $currentUserId = Auth::getUserId();

        if (Auth::isAdmin()) {
            return true;
        }

        if (self::can('comment_delete')) {
            return $currentUserId && $commentUserId && $currentUserId == $commentUserId;
        }

        return false;
    }

    public static function canPostComments($postId) {
        return self::can('post_comments');
    }

    public static function canViewAllComments() {
        return Auth::isAdmin() || self::can('comment_edit_no_moderations');
    }
}