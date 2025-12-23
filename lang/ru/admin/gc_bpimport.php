<?php
$MESS['gc_BPIMPORT_TITLE'] = 'Массовый импорт бизнес-процессов';
$MESS['gc_BPIMPORT_DESCRIPTION'] = 'Модуль позволяет массово импортировать бизнес-процессы из файла .bp в несколько инфоблоков одновременно';
$MESS['gc_BPIMPORT_UPLOAD_FILE'] = 'Загрузить файл .bp';
$MESS['gc_BPIMPORT_SELECT_INFOBLOCKS'] = 'Выберите инфоблоки для импорта';
$MESS['gc_BPIMPORT_IMPORT_BUTTON'] = 'Импортировать БП';
$MESS['gc_BPIMPORT_FILE_UPLOADED'] = 'Файл успешно загружен';
$MESS['gc_BPIMPORT_IMPORT_SUCCESS'] = 'Бизнес-процессы успешно импортированы';
$MESS['gc_BPIMPORT_ERROR_FILE_UPLOAD'] = 'Ошибка загрузки файла';
$MESS['gc_BPIMPORT_ERROR_FILE_FORMAT'] = 'Неверный формат файла';
$MESS['gc_BPIMPORT_ERROR_NO_INFOBLOCKS'] = 'Не выбрано ни одного инфоблока';
$MESS['gc_BPIMPORT_ERROR_IMPORT'] = 'Ошибка импорта бизнес-процесса';
$MESS['gc_BPIMPORT_STEP1'] = 'Шаг 1: Загрузка файла';
$MESS['gc_BPIMPORT_STEP2'] = 'Шаг 2: Выбор инфоблоков';
$MESS['gc_BPIMPORT_STEP3'] = 'Шаг 3: Импорт';
$MESS['gc_BPIMPORT_BACK'] = 'Назад';
$MESS['gc_BPIMPORT_NEXT'] = 'Далее';

// Export functionality
$MESS['gc_BPIMPORT_TAB_IMPORT'] = 'Импорт БП';
$MESS['gc_BPIMPORT_TAB_EXPORT'] = 'Экспорт БП';
$MESS['gc_BPIMPORT_TAB_MIGRATION'] = 'Миграция БП';
$MESS['gc_BPIMPORT_TAB_STORAGE'] = 'Хранилище БП';

$MESS['gc_BPIMPORT_EXPORT_SELECT_IBLOCK'] = 'Выберите инфоблок для экспорта БП';
$MESS['gc_BPIMPORT_EXPORT_FORMAT'] = 'Формат экспорта';
$MESS['gc_BPIMPORT_EXPORT_JSON'] = 'JSON (рекомендуется)';
$MESS['gc_BPIMPORT_EXPORT_YAML'] = 'YAML';
$MESS['gc_BPIMPORT_EXPORT_BP'] = 'Битрикс BP';
$MESS['gc_BPIMPORT_EXPORT_BUTTON'] = 'Экспортировать БП';
$MESS['gc_BPIMPORT_EXPORT_SUCCESS'] = 'БП успешно экспортированы';
$MESS['gc_BPIMPORT_EXPORT_ERROR'] = 'Ошибка экспорта БП';
$MESS['gc_BPIMPORT_EXPORT_NO_BP'] = 'В выбранном инфоблоке нет настроенных бизнес-процессов';

// Storage and versioning
$MESS['gc_BPIMPORT_STORAGE_TITLE'] = 'Хранилище бизнес-процессов';
$MESS['gc_BPIMPORT_VERSION'] = 'Версия';
$MESS['gc_BPIMPORT_EXPORT_DATE'] = 'Дата экспорта';
$MESS['gc_BPIMPORT_AUTHOR'] = 'Автор';
$MESS['gc_BPIMPORT_SOURCE_IBLOCK'] = 'Исходный инфоблок';
$MESS['gc_BPIMPORT_DOWNLOAD'] = 'Скачать';
$MESS['gc_BPIMPORT_MIGRATE'] = 'Мигрировать';
$MESS['gc_BPIMPORT_DELETE'] = 'Удалить';

// Migration
$MESS['gc_BPIMPORT_MIGRATION_SELECT_BP'] = 'Выберите БП для миграции';
$MESS['gc_BPIMPORT_MIGRATION_TARGET_INFOBLOCKS'] = 'Целевые инфоблоки';
$MESS['gc_BPIMPORT_MIGRATION_SUCCESS'] = 'Миграция завершена успешно';
$MESS['gc_BPIMPORT_MIGRATION_ERROR'] = 'Ошибка миграции';

// CLI
$MESS['gc_BPIMPORT_CLI_HELP'] = 'Команды CLI для миграции БП';
$MESS['gc_BPIMPORT_CLI_EXPORT'] = 'php /bitrix/modules/main/tools/console.php gc:bp:export --iblock-id=ID [--format=json]';
$MESS['gc_BPIMPORT_CLI_IMPORT'] = 'php /bitrix/modules/main/tools/console.php gc:bp:import --file=path/to/file.json --target-infoblocks=1,2,3';