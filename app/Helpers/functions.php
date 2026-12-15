<?php

declare(strict_types=1);

/**
 * Loader helper global. Fungsi dikelompokkan per tujuan:
 *
 *  - format.php  : e(), money(), datetime_id(), date_id(), initials()
 *  - http.php    : config(), base_url(), asset(), url(), input(), redirect(), active_menu()
 *  - session.php : flash(), flashes(), flash_errors(), errors(), old(), keep_old()
 *  - auth.php    : auth_user(), can(), csrf_token(), csrf_field()
 *  - status.php  : status_meta(), status_badge(), status_label()
 */

require_once __DIR__ . '/format.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/status.php';
require_once __DIR__ . '/media.php';
