<?php
namespace users;

class UsersSettings {
    public static function getForm($currentSettings) {
        $fieldsets = [
            new \Fieldset(LANG_CONTROLLER_USERS_SETTINGS_FIELDSET_GENERAL, [
                'icon' => 'palette',
                'columns' => '6',
                'fields' => [
                    \FieldFactory::checkbox('show_filter', [
                        'title' => LANG_CONTROLLER_USERS_SETTINGS_SHOW_FILTER,
                        'default' => true,
                        'switch' => true
                    ]),
                    \FieldFactory::checkbox('show_info', [
                        'title' => LANG_CONTROLLER_USERS_SETTINGS_SHOW_INFO,
                        'hint' => LANG_CONTROLLER_USERS_SETTINGS_SHOW_INFO_HINT,
                        'default' => true,
                        'switch' => true
                    ]),
                    \FieldFactory::checkbox('admin_top', [
                        'title' => LANG_CONTROLLER_USERS_SETTINGS_ADMIN_TOP,
                        'default' => true,
                        'switch' => true
                    ]),
                    \FieldFactory::checkbox('show_last_achievement', [
                        'title' => LANG_CONTROLLER_USERS_SETTINGS_SHOW_LAST_ACHIEVEMENT,
                        'hint' => LANG_CONTROLLER_USERS_SETTINGS_SHOW_LAST_ACHIEVEMENT_HINT,
                        'default' => true,
                        'switch' => true
                    ]),
                    \FieldFactory::checkbox('show_banned_users', [
                        'title' => LANG_CONTROLLER_USERS_SETTINGS_SHOW_BANNED_USERS,
                        'hint' => LANG_CONTROLLER_USERS_SETTINGS_SHOW_BANNED_USERS_HINT,
                        'default' => true,
                        'switch' => true
                    ]),
                    \FieldFactory::checkbox('hide_users_list_from_guests', [
                        'title' => LANG_CONTROLLER_USERS_SETTINGS_HIDE_LIST_FROM_GUESTS,
                        'hint' => LANG_CONTROLLER_USERS_SETTINGS_HIDE_LIST_FROM_GUESTS_HINT,
                        'default' => false,
                        'switch' => true
                    ]),
                    \FieldFactory::checkbox('admin_profile_for_guests', [
                        'title' => LANG_CONTROLLER_USERS_SETTINGS_ADMIN_PROFILE_FOR_GUESTS,
                        'hint' => LANG_CONTROLLER_USERS_SETTINGS_ADMIN_PROFILE_FOR_GUESTS_HINT,
                        'default' => false,
                        'switch' => true,
                        'show' => 'field:hide_users_list_from_guests'
                    ])
                ]
            ]),

        ];

        ob_start();
        ?>
        <div class="row">
            <?php foreach ($fieldsets as $fieldset) { ?>
            <div class="col-md-12">
                <?= $fieldset->render($currentSettings) ?>
            </div>
            <?php } ?>
        </div>
        <?php
        return ob_get_clean();
    }
}