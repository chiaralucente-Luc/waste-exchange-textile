<?php
declare(strict_types=1);

/**
 * Definizione rotte.
 * Formato: [METODO, URI, Controller@method, livello_min_o_'guest', [middleware_extra]]
 * Livelli: 0..4 oppure 'guest' (deve essere non autenticato) oppure 'any' (auth opzionale)
 */

return [

    // ───── PUBBLICHE ─────
    ['GET',  '/',                              'Public\HomeController@index',           'any'],
    ['GET',  '/materiali',                     'Public\MaterialListController@index',   'any'],
    ['GET',  '/materiali/{id}',                'Public\MaterialDetailController@show',  1],
    ['GET',  '/pubblica',                      'Public\QuickMaterialController@showForm', 1],
    ['POST', '/pubblica',                      'Public\QuickMaterialController@store',    1],

    // ───── AUTH ─────
    ['GET',  '/login',                         'Auth\LoginController@showForm',         'guest'],
    ['POST', '/login',                         'Auth\LoginController@authenticate',     'guest'],
    ['POST', '/logout',                        'Auth\LogoutController@logout',          1],
    ['GET',  '/registrazione',                 'Auth\RegisterController@showForm',      'guest'],
    ['POST', '/registrazione',                 'Auth\RegisterController@store',         'guest'],
    ['GET',  '/verifica-email',                'Auth\RegisterController@verifyEmail',   'guest'],
    ['GET',  '/password-reset',                'Auth\PasswordResetController@showRequest', 'guest'],
    ['POST', '/password-reset',                'Auth\PasswordResetController@sendLink',    'guest'],
    ['GET',  '/password-reset/conferma',       'Auth\PasswordResetController@showReset',   'guest'],
    ['POST', '/password-reset/conferma',       'Auth\PasswordResetController@reset',       'guest'],

    // ───── UTENTE (L1) ─────
    ['GET',  '/dashboard',                     'User\DashboardController@index',                  1],
    ['POST', '/materiali/{id}/contatto',       'User\ContactRequestController@store',             1],
    ['GET',  '/account',                       'User\AccountController@show',                     1],
    ['POST', '/account/oblio',                 'User\AccountController@gdprErase',                1],
    ['POST', '/account/export',                'User\AccountController@gdprExport',               1],
    ['POST', '/materiali/{id}/segnala',        'User\ReportController@store',                     1],

    // ───── GESTORE (L2) ─────
    ['GET',  '/gestore/materiali',             'Manager\MaterialController@index',                2],
    ['GET',  '/gestore/materiali/nuovo',       'Manager\MaterialController@create',               2],
    ['POST', '/gestore/materiali',             'Manager\MaterialController@store',                2],
    ['GET',  '/gestore/materiali/{id}/modifica','Manager\MaterialController@edit',                 2],
    ['POST', '/gestore/materiali/{id}',        'Manager\MaterialController@update',               2],
    ['POST', '/gestore/materiali/{id}/elimina','Manager\MaterialController@destroy',              2],
    ['GET',  '/gestore/richieste',             'Manager\ContactInboxController@index',            2],
    ['POST', '/gestore/richieste/{id}/rispondi','Manager\ContactInboxController@reply',           2],
    ['GET',  '/gestore/import-excel',          'Manager\ImportExcelController@showForm',          2],
    ['POST', '/gestore/import-excel',          'Manager\ImportExcelController@upload',            2],
    ['GET',  '/gestore/azienda',               'Manager\CompanyProfileController@edit',           2],
    ['POST', '/gestore/azienda',               'Manager\CompanyProfileController@update',         2],

    // ───── ADMIN (L3) ─────
    ['GET',  '/admin/moderazione',             'Admin\ModerationController@queue',                3],
    ['POST', '/admin/moderazione/{id}/approva','Admin\ModerationController@approve',              3],
    ['POST', '/admin/moderazione/{id}/sospendi','Admin\ModerationController@suspend',             3],
    ['POST', '/admin/moderazione/{id}/rimuovi','Admin\ModerationController@remove',               3],
    ['GET',  '/admin/aziende',                 'Admin\CompanyVerifyController@index',             3],
    ['POST', '/admin/aziende/{id}/verifica',   'Admin\CompanyVerifyController@verify',            3],
    ['POST', '/admin/aziende/{id}/sospendi',   'Admin\CompanyVerifyController@suspend',           3],
    ['GET',  '/admin/segnalazioni',            'Admin\ReportController@index',                    3],
    ['POST', '/admin/segnalazioni/{id}/chiudi','Admin\ReportController@handle',                   3],

    // ───── SUPER ADMIN (L4) ─────
    ['GET',  '/superadmin/utenti',             'SuperAdmin\UserManagementController@index',       4],
    ['POST', '/superadmin/utenti/{id}/ruolo',  'SuperAdmin\RoleManagementController@assign',      4],
    ['POST', '/superadmin/utenti/{id}/sospendi','SuperAdmin\UserManagementController@suspend',    4],
    ['POST', '/superadmin/utenti/{id}/oblio',  'SuperAdmin\UserManagementController@gdprErase',   4],
    ['GET',  '/superadmin/audit',              'SuperAdmin\AuditLogController@index',             4],
    ['GET',  '/superadmin/impostazioni',       'SuperAdmin\SystemSettingsController@show',        4],

    // ───── HEALTH ─────
    ['GET',  '/healthz',                       'Public\HealthController@check',                   'any'],

    // ───── LEGAL ─────
    ['GET',  '/termini',                       'Public\LegalController@terms',                    'any'],
    ['GET',  '/privacy',                       'Public\LegalController@privacy',                  'any'],
    ['GET',  '/cookie',                        'Public\LegalController@cookie',                   'any'],
];
