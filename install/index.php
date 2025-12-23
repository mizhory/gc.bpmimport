<?php
class gc_bpimport extends \CModule
{
    var $MODULE_ID = 'gc.bpimport';
    var $MODULE_NAME = 'Модуль массового импорта бизнес-процессов';
    var $PARTNER_NAME = 'GC';
    var $PARTNER_URI = '';
    var $MODULE_VERSION;
    var $MODULE_VERSION_DATE;

    function __construct()
    {
        $arModuleVersion = array();
        require_once(dirname(__FILE__) . "/version.php");

        if (is_array($arModuleVersion) && array_key_exists("VERSION", $arModuleVersion)) {
            $this->MODULE_VERSION = $arModuleVersion["VERSION"];
            $this->MODULE_VERSION_DATE = $arModuleVersion["VERSION_DATE"];
        }
    }

    function DoInstall()
    {
        $this->InstallFiles();
        RegisterModule($this->MODULE_ID);
        \Bitrix\Main\Loader::includeModule($this->MODULE_ID);
    }

    function DoUninstall()
    {
        \Bitrix\Main\Loader::includeModule($this->MODULE_ID);
        $this->UnInstallFiles();
        UnRegisterModule($this->MODULE_ID);
    }

    function InstallFiles()
    {
        // Копируем файл-обертку в админку
        $sourceFile = $_SERVER["DOCUMENT_ROOT"] . "/local/modules/" . $this->MODULE_ID . "/admin/gc_bpimport_wrapper.php";
        $targetFile = $_SERVER["DOCUMENT_ROOT"] . "/bitrix/admin/gc_bpimport.php";
        
        if (file_exists($sourceFile)) {
            copy($sourceFile, $targetFile);
        }

        return true;
    }

    function UnInstallFiles()
    {
        // Удаляем админский файл
        if (file_exists($_SERVER["DOCUMENT_ROOT"] . "/bitrix/admin/gc_bpimport.php")) {
            unlink($_SERVER["DOCUMENT_ROOT"] . "/bitrix/admin/gc_bpimport.php");
        }

        return true;
    }
}