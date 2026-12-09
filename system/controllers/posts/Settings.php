<?php
namespace posts;

class PostSettings {
    public static function getForm($currentSettings) {
        $fieldsets = [
            new \Fieldset(LANG_CONTROLLER_POSTS_SETTINGS_FIELDSET_HOME_PAGE, [
                'icon' => 'house-door',
                'columns' => '12',
                'fields' => [
                    \FieldFactory::select('homepage_type', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_HOMEPAGE_TYPE,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_HOMEPAGE_TYPE_HINT,
                        'default' => 'default',
                        'options' => [
                            'default' => LANG_CONTROLLER_POSTS_SETTINGS_HOMEPAGE_TYPE_DEFAULT,
                            'posts_list' => LANG_CONTROLLER_POSTS_SETTINGS_HOMEPAGE_TYPE_POSTS_LIST
                        ]
                    ]),
                    \FieldFactory::number('homepage_posts_per_page', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_POSTS_PER_PAGE,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_POSTS_PER_PAGE_HINT,
                        'default' => 10,
                        'min' => 1,
                        'max' => 50,
                        'show' => 'field:homepage_type = posts_list'
                    ]),
                    \FieldFactory::alert('homepage_info', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_HOMEPAGE_INFO_TITLE,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_HOMEPAGE_INFO_HINT,
                        'type' => 'info',
                        'icon' => 'info-circle',
                        'full_width' => true
                    ])
                ]
            ]),
            new \Fieldset(LANG_CONTROLLER_POSTS_SETTINGS_FIELDSET_REACTIONS, [
                'icon' => 'emoji-smile',
                'columns' => '12',
                'fields' => [
                    \FieldFactory::checkbox('enable_reactions', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_ENABLE_REACTIONS,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_ENABLE_REACTIONS_HINT,
                        'default' => false,
                        'switch' => true,
                    ]),
                    \FieldFactory::checkbox('reactions_allow_guests', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_ALLOW_GUESTS,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_ALLOW_GUESTS_HINT,
                        'default' => false,
                        'switch' => true,
                        'show' => 'field:enable_reactions',
                    ]),
                    \FieldFactory::checkbox('reactions_custom_set', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_CUSTOM_SET,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_CUSTOM_SET_HINT,
                        'default' => false,
                        'switch' => true,
                        'show' => 'field:enable_reactions',
                    ]),
                    \FieldFactory::repeater('reactions_list', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_LIST,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_LIST_HINT,
                        'show' => 'field:reactions_custom_set',
                        'repeater_columns' => 3,
                        'fields' => [
                            [
                                'name' => 'icon',
                                'title' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_ICON,
                                'hint' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_ICON_HINT,
                                'type' => 'string',
                                'placeholder' => '👍'
                            ],
                            [
                                'name' => 'title',
                                'title' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_TITLE,
                                'hint' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_TITLE_HINT,
                                'type' => 'string'
                            ]
                        ]
                    ]),
                    \FieldFactory::alert('reactions_info', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_INFO_TITLE,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_REACTIONS_INFO_HINT,
                        'type' => 'info',
                        'icon' => 'info-circle',
                        'full_width' => true,
                        'show' => 'field:enable_reactions'
                    ])
                ]
            ]),
            new \Fieldset(LANG_CONTROLLER_POSTS_SETTINGS_FIELDSET_ADULT_CONTENT, [
                'icon' => '18-plus',
                'columns' => '12',
                'fields' => [
                    \FieldFactory::select('adult_content_action', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_CONTENT_ACTION,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_CONTENT_ACTION_HINT,
                        'default' => 'none',
                        'options' => [
                            'none' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_ACTION_NONE,
                            'age_check' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_ACTION_AGE_CHECK,
                            'redirect_login' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_ACTION_REDIRECT_LOGIN
                        ]
                    ]),
                    \FieldFactory::number('adult_min_age', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_MIN_AGE,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_MIN_AGE_HINT,
                        'default' => 18,
                        'min' => 16,
                        'max' => 21,
                        'show' => 'field:adult_content_action != none'
                    ]),
                    \FieldFactory::checkbox('adult_remember_decision', [
                        'title' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_REMEMBER,
                        'hint' => LANG_CONTROLLER_POSTS_SETTINGS_ADULT_REMEMBER_HINT,
                        'default' => true,
                        'switch' => true,
                        'show' => 'field:adult_content_action = age_check'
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