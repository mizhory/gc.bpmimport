<?php

namespace GC\BPImport\Console;

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use gc\BPImport\Helpers\BPManager;

Loader::includeModule('gc.bpimport');

class ExportCommand
{
    public static function run($args)
    {
        $options = self::parseArgs($args);
        
        if (!isset($options['iblock-id'])) {
            echo "Ошибка: Не указан ID инфоблока\n";
            echo "Использование: php console.php gc:bp:export --iblock-id=ID [--format=json] [--output=path]\n";
            return false;
        }
        
        $iblockId = intval($options['iblock-id']);
        $format = $options['format'] ?? 'json';
        $outputPath = $options['output'] ?? null;
        
        if (!in_array($format, ['json', 'yaml', 'bp'])) {
            echo "Ошибка: Неподдерживаемый формат '$format'. Доступные: json, yaml, bp\n";
            return false;
        }
        
        try {
            $result = BPManager::exportFromIblock($iblockId, $format, 0);
            
            echo "Экспорт успешно завершен:\n";
            echo "  Файл: {$result['filename']}\n";
            echo "  Размер: " . number_format($result['size'] / 1024, 2) . " KB\n";
            echo "  Шаблонов БП: {$result['templates_count']}\n";
            
            // Если указан custom путь для вывода
            if ($outputPath) {
                $sourceFile = $result['filepath'];
                $targetFile = $outputPath;
                
                if (copy($sourceFile, $targetFile)) {
                    echo "  Скопировано в: $targetFile\n";
                } else {
                    echo "  Предупреждение: Не удалось скопировать в $targetFile\n";
                }
            }
            
            return true;
            
        } catch (\Exception $e) {
            echo "Ошибка экспорта: " . $e->getMessage() . "\n";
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