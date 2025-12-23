<?php

namespace GC\BPImport\Console;

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use gc\BPImport\Helpers\BPManager;

Loader::includeModule('gc.bpimport');

class ImportCommand
{
    public static function run($args)
    {
        $options = self::parseArgs($args);
        
        if (!isset($options['file'])) {
            echo "Ошибка: Не указан файл для импорта\n";
            echo "Использование: php console.php gc:bp:import --file=path/to/file.json --target-infoblocks=1,2,3\n";
            return false;
        }
        
        if (!isset($options['target-infoblocks'])) {
            echo "Ошибка: Не указаны целевые инфоблоки\n";
            echo "Использование: php console.php gc:bp:import --file=path/to/file.json --target-infoblocks=1,2,3\n";
            return false;
        }
        
        $filepath = $options['file'];
        $targetInfoblocks = array_map('intval', explode(',', $options['target-infoblocks']));
        
        if (!file_exists($filepath)) {
            echo "Ошибка: Файл не найден: $filepath\n";
            return false;
        }
        
        if (empty($targetInfoblocks)) {
            echo "Ошибка: Не указаны целевые инфоблоки\n";
            return false;
        }
        
        try {
            $result = BPManager::importToInfoblocks($filepath, $targetInfoblocks, 0);
            
            echo "Импорт завершен:\n";
            echo "  Всего импортировано: {$result['total_imported']} БП\n";
            
            foreach ($result['results'] as $iblockId => $count) {
                echo "  Инфоблок $iblockId: $count БП\n";
            }
            
            if (!empty($result['errors'])) {
                echo "\nОшибки:\n";
                foreach ($result['errors'] as $error) {
                    echo "  - $error\n";
                }
            }
            
            return true;
            
        } catch (\Exception $e) {
            echo "Ошибка импорта: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    private static function parseArgs($args)
    {
        $options = [];
        
        foreach ($args as $arg) {
            if (strpos($arg, '--') === 0) {
                $parts = explode('=', substr($arg, 2), 2);
                $key = $parts[0];
                $value = isset($parts[1]) ? $parts[1] : true;
                $options[$key] = $value;
            }
        }
        
        return $options;
    }
}