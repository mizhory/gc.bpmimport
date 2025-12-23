<?php

namespace GC\BPImport\Helpers;

use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\IO\File;
use CBPWorkflowTemplateLoader;

Loader::includeModule('bizproc');
Loader::includeModule('iblock');

class BPManager
{
    const STORAGE_PATH = '/upload/gc_bp/';
    
    /**
     * Экспорт бизнес-процессов из инфоблока
     */
    public static function exportFromIblock($iblockId, $format = 'json', $userId = null)
    {
        $documentRoot = Application::getDocumentRoot();
        $storagePath = $documentRoot . self::STORAGE_PATH;
        
        // Создаем директорию если не существует
        if (!Directory::isDirectoryExists($storagePath)) {
            Directory::createDirectory($storagePath);
        }
        
        // Получаем все шаблоны БП для данного инфоблока
        $templates = self::getBPTemplatesForIblock($iblockId);
        
        if (empty($templates)) {
            throw new \Exception('В инфоблоке нет настроенных бизнес-процессов');
        }
        
        $exportData = [
            'meta' => [
                'export_date' => date('Y-m-d H:i:s'),
                'author' => $userId ?: (isset($GLOBALS['USER']) ? $GLOBALS['USER']->GetID() : 0),
                'source_iblock' => $iblockId,
                'format' => $format,
                'version' => '1.0',
                'bitrix_version' => defined('SM_VERSION') ? SM_VERSION : 'unknown'
            ],
            'templates' => $templates
        ];
        
        $iblockInfo = \CIBlock::GetByID($iblockId)->Fetch();
        $filename = sprintf(
            '%s_iblock_%d_%s_%s.%s',
            date('Y-m-d_H-i-s'),
            $iblockId,
            self::transliterate($iblockInfo['NAME'] ?? 'unnamed'),
            'v' . self::getNextVersion($iblockId),
            $format
        );
        
        $filepath = $storagePath . $filename;
        
        switch ($format) {
            case 'json':
                $content = json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                break;
            case 'yaml':
                if (!class_exists('Symfony\Component\Yaml\Yaml')) {
                    throw new \Exception('YAML библиотека недоступна');
                }
                $content = \Symfony\Component\Yaml\Yaml::dump($exportData, 10, 2, \Symfony\Component\Yaml\Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK);
                break;
            case 'bp':
            default:
                $content = serialize($exportData);
                break;
        }
        
        if (!file_put_contents($filepath, $content)) {
            throw new \Exception('Ошибка записи файла экспорта');
        }
        
        // Сохраняем метаданные в БД
        self::saveExportMetadata($filename, $exportData['meta']);
        
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'size' => filesize($filepath),
            'templates_count' => count($templates)
        ];
    }
    
    /**
     * Получение шаблонов БП для инфоблока
     */
    private static function getBPTemplatesForIblock($iblockId)
    {
        $templates = [];
        $documentType = ['iblock', 'CIBlockDocument', 'iblock_' . $iblockId];
        
        $dbResult = WorkflowTemplateTable::getList([
            'filter' => [
                'ENTITY' => $documentType[0],
                'DOCUMENT_TYPE' => $documentType[2]
            ]
        ]);
        
        while ($template = $dbResult->fetch()) {
            // Экспортируем полные данные шаблона
            $templateData = CBPWorkflowTemplateLoader::ExportTemplate($template['ID']);
            if ($templateData) {
                $templates[] = [
                    'id' => $template['ID'],
                    'name' => $template['NAME'],
                    'description' => $template['DESCRIPTION'],
                    'template_data' => $templateData,
                    'auto_execute' => $template['AUTO_EXECUTE'],
                    'active' => $template['ACTIVE']
                ];
            }
        }
        
        return $templates;
    }
    
    /**
     * Импорт .bpt файлов в указанные инфоблоки
     */
    public static function importToInfoblocks($filepath, $targetInfoblocks, $userId = null)
    {
        if (!file_exists($filepath)) {
            throw new \Exception('Файл не найден: ' . $filepath);
        }
        
        $content = file_get_contents($filepath);
        $extension = pathinfo($filepath, PATHINFO_EXTENSION);
        
        // Поддерживаем только .bpt файлы (стандартный формат Битрикс)
        if ($extension !== 'bpt') {
            throw new \Exception('Поддерживаются только .bpt файлы');
        }
        
        $results = [];
        $errors = [];
        
        foreach ($targetInfoblocks as $iblockId) {
            try {
                // Используем встроенный функционал Битрикс ImportTemplate
                $templateId = \CBPWorkflowTemplateLoader::ImportTemplate(
                    0, // Новый шаблон
                    ['lists', 'Bitrix\\Lists\\BizprocDocumentLists', 'iblock_' . $iblockId],
                    0, // Не автозапуск
                    'Импортированный БП',
                    'Импорт из .bpt файла',
                    $content
                );
                
                if ($templateId) {
                    $results[$iblockId] = 1;
                } else {
                    $errors[] = "Ошибка импорта в инфоблок ID: " . $iblockId;
                }
                
            } catch (\Exception $e) {
                $errors[] = "Ошибка импорта в инфоблок ID: " . $iblockId . " - " . $e->getMessage();
            }
        }
        
        return [
            'results' => $results,
            'errors' => $errors,
            'total_imported' => array_sum($results)
        ];
    }
    
    
    /**
     * Получение списка экспортированных БП
     */
    public static function getStoredBPs()
    {
        $documentRoot = Application::getDocumentRoot();
        $storagePath = $documentRoot . self::STORAGE_PATH;
        
        if (!Directory::isDirectoryExists($storagePath)) {
            return [];
        }
        
        $files = [];
        $directory = new Directory($storagePath);
        
        foreach ($directory->getChildren() as $file) {
            if ($file instanceof File && in_array($file->getExtension(), ['json', 'yaml', 'yml', 'bp'])) {
                $metadata = self::getFileMetadata($file->getName());
                $files[] = [
                    'filename' => $file->getName(),
                    'filepath' => $file->getPath(),
                    'size' => $file->getSize(),
                    'modified' => $file->getModificationTime(),
                    'metadata' => $metadata
                ];
            }
        }
        
        // Сортируем по дате модификации (новые сначала)
        usort($files, function($a, $b) {
            return $b['modified'] - $a['modified'];
        });
        
        return $files;
    }
    
    /**
     * Получение метаданных файла
     */
    private static function getFileMetadata($filename)
    {
        // Попробуем извлечь из имени файла
        if (preg_match('/(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})_iblock_(\d+)_(.+)_v(\d+)\.(.+)/', $filename, $matches)) {
            return [
                'export_date' => str_replace('_', ' ', str_replace('-', ':', $matches[1])),
                'source_iblock' => $matches[2],
                'name' => $matches[3],
                'version' => $matches[4],
                'format' => $matches[5]
            ];
        }
        
        return [];
    }
    
    /**
     * Сохранение метаданных экспорта
     */
    private static function saveExportMetadata($filename, $metadata)
    {
        // Можно добавить логирование в будущем
    }
    
    /**
     * Получение следующей версии для инфоблока
     */
    private static function getNextVersion($iblockId)
    {
        $documentRoot = Application::getDocumentRoot();
        $storagePath = $documentRoot . self::STORAGE_PATH;
        
        if (!Directory::isDirectoryExists($storagePath)) {
            return 1;
        }
        
        $maxVersion = 0;
        $directory = new Directory($storagePath);
        
        foreach ($directory->getChildren() as $file) {
            if ($file instanceof File && preg_match('/iblock_' . $iblockId . '_.*_v(\d+)\./', $file->getName(), $matches)) {
                $maxVersion = max($maxVersion, (int)$matches[1]);
            }
        }
        
        return $maxVersion + 1;
    }
    
    /**
     * Транслитерация для безопасных имен файлов
     */
    private static function transliterate($text)
    {
        $text = mb_strtolower($text);
        
        $replace = [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
            'е' => 'e', 'ё' => 'yo', 'ж' => 'zh', 'з' => 'z', 'и' => 'i',
            'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
            'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
            'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch',
            'ш' => 'sh', 'щ' => 'sch', 'ь' => '', 'ы' => 'y', 'ъ' => '',
            'э' => 'e', 'ю' => 'yu', 'я' => 'ya'
        ];
        
        $text = strtr($text, $replace);
        $text = preg_replace('/[^a-z0-9_-]/', '_', $text);
        $text = preg_replace('/_{2,}/', '_', $text);
        $text = trim($text, '_');
        
        return substr($text, 0, 50);
    }
    
    /**
     * Удаление файла БП
     */
    public static function deleteStoredBP($filename)
    {
        $documentRoot = Application::getDocumentRoot();
        $filepath = $documentRoot . self::STORAGE_PATH . $filename;
        
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        
        return false;
    }
    
}