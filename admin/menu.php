<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

$module_id = "gc.bpimport";

if (!$USER->IsAdmin()) {
    return [];
}

return [
    "parent_menu" => "global_menu_services",
    "section" => "gc_bpimport",
    "sort" => 1000,
    "text" => "Импорт БП",
    "title" => "Массовый импорт бизнес-процессов",
    "url" => "gc_bpimport.php",
    "icon" => "",
    "page_icon" => "",
    "items_id" => "gc_bpimport",
];