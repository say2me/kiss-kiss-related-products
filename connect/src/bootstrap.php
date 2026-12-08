<?php
/**
 * The newest copy's classes, loaded once by the registry.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

use Vscm\KissKissConnect\Module;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ConnectError.php';
require_once __DIR__ . '/Client.php';
require_once __DIR__ . '/Challenge.php';
require_once __DIR__ . '/Connection.php';
require_once __DIR__ . '/Status.php';
require_once __DIR__ . '/Screens.php';
require_once __DIR__ . '/Card.php';
require_once __DIR__ . '/Module.php';

Module::boot();
