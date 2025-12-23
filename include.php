<?php
/**
 * Autoloader for gc.bpimport module
 *
 */
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();
$moduleId = "gc.bpimport";
$arClasses = [
    "GC\\BPImport\\Console\\ExportCommand" => 'lib/console/exportcommand.php',
    "GC\\BPImport\\Console\\ImportCommand" => 'lib/console/importcommand.php',
    "GC\\BPImport\\Helpers\\BPManager" => 'lib/helpers/bpmanager.php',
];
\Bitrix\Main\Loader::registerAutoLoadClasses(
    $moduleId,
    $arClasses
);

