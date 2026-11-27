<?php
return [
    'admin/templates' => ['controller' => 'Templates', 'action' => 'adminIndex', 'admin' => true],
    'admin/templates/read' => ['controller' => 'Templates', 'action' => 'adminRead', 'admin' => true],
    'admin/templates/save' => ['controller' => 'Templates', 'action' => 'adminSave', 'admin' => true],
    'admin/templates/backups' => ['controller' => 'Templates', 'action' => 'adminBackups', 'admin' => true],
    'admin/templates/restore' => ['controller' => 'Templates', 'action' => 'adminRestore', 'admin' => true],
    'admin/templates/delete-backup' => ['controller' => 'Templates', 'action' => 'adminDeleteBackup', 'admin' => true],
];