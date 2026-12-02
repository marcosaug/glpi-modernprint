<?php

declare(strict_types=1);

include('../../../inc/includes.php');

Session::checkLoginUser();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    Html::displayErrorAndDie(__('ID de chamado invalido.', 'modernprint'));
}

$ticket = new Ticket();
if (!$ticket->getFromDB($id) || !$ticket->can($id, READ)) {
    Html::displayRightError();
}

$allowedModes = ['pickup', 'release', 'full'];
$rawMode      = (string)($_GET['mode'] ?? 'full');
$mode         = in_array($rawMode, $allowedModes, true) ? $rawMode : 'full';

PluginModernprintPrint::renderPrintPage($id, $mode);

