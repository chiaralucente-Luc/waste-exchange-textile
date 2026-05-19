<?php
declare(strict_types=1);

return [
    'levels' => [
        'visualizzatore' => 0,
        'utente'         => 1,
        'gestore'        => 2,
        'admin'          => 3,
        'super_admin'    => 4,
    ],
    'labels' => [
        0 => 'Visualizzatore',
        1 => 'Utente',
        2 => 'Gestore',
        3 => 'Admin',
        4 => 'Super Admin',
    ],
    'permissions' => [
        0 => ['material.view_public'],
        1 => ['material.view_full', 'contact_request.create', 'contact_request.view_own',
              'report.create', 'gdpr.export_own', 'gdpr.erase_own'],
        2 => ['material.create', 'material.update_own', 'material.delete_own',
              'company.update_own', 'excel.import', 'contact_request.reply'],
        3 => ['material.moderate', 'material.suspend', 'material.remove',
              'company.verify', 'report.handle', 'user.view_any'],
        4 => ['user.create', 'user.update_any', 'user.suspend_any',
              'role.assign', 'system.settings', 'audit.view',
              'gdpr.export_any', 'gdpr.erase_any'],
    ],
];
