# Модуль Импорт бизнес-процессов" (gc.bpimport)

Модуль для массового импорта и экспорта бизнес-процессов в 1С-Битрикс с поддержкой миграции между окружениями.

## Возможности

### 🔄 Импорт БП
- Загрузка файлов формата .bp, .json, .yaml, .yml
- Массовая установка БП в несколько инфоблоков одновременно
- Автоматическая замена DOCUMENT_TYPE и IBLOCK_ID
- Валидация структуры файлов

### 📤 Экспорт БП
- Экспорт БП из любого инфоблока с настроенными процессами
- Поддержка форматов: JSON (рекомендуется), YAML, Битрикс BP
- Сохранение метаданных: дата экспорта, автор, исходный инфоблок
- Автоматическая версионность экспортов

### 🏪 Хранилище БП
- Локальное хранение в `/upload/gc_bp/`
- Управление версиями процессов
- Скачивание и удаление файлов
- Метаданные экспортов

### 🚀 Миграция между окружениями
- Веб-интерфейс для миграции сохраненных БП
- CLI-команды для автоматизации
- Поддержка batch-операций

## Установка

1. Скопируйте модуль в `/local/modules/gc.bpimport/`
2. В админке Битрикс перейдите в Marketplace → Установленные решения
3. Найдите "Модуль массового импорта бизнес-процессов" и установите

## Использование

### Веб-интерфейс

Перейдите в админке: **Сервис → Импорт БП**

Доступно 4 вкладки:
- **Импорт БП**: Загрузка файлов и импорт в инфоблоки
- **Экспорт БП**: Экспорт процессов из инфоблока
- **Миграция БП**: Перенос сохраненных процессов
- **Хранилище БП**: Управление экспортированными файлами

### CLI-команды

#### Экспорт БП
```bash
# Экспорт в JSON (рекомендуется)
php /local/modules/gc.bpimport/cli/console.php gc:bp:export --iblock-id=25 --format=json

# Экспорт в YAML
php /local/modules/gc.bpimport/cli/console.php gc:bp:export --iblock-id=25 --format=yaml --output=/tmp/bp_export.yaml

# Экспорт в Битрикс BP формат
php /local/modules/gc.bpimport/cli/console.php gc:bp:export --iblock-id=25 --format=bp
```

#### Импорт БП
```bash
# Импорт в несколько инфоблоков
php /local/modules/gc.bpimport/cli/console.php gc:bp:import --file=/upload/gc_bp/export.json --target-infoblocks=26,27,28

# Импорт из локального файла
php /local/modules/gc.bpimport/cli/console.php gc:bp:import --file=/path/to/backup.json --target-infoblocks=30
```

#### Справка
```bash
php /local/modules/gc.bpimport/cli/console.php help
```

## Сценарии использования

### 1. Резервное копирование БП
```bash
# Экспортируем все критические инфоблоки
php console.php gc:bp:export --iblock-id=25 --format=json
php console.php gc:bp:export --iblock-id=26 --format=json
php console.php gc:bp:export --iblock-id=27 --format=json
```

### 2. Миграция dev → prod
```bash
# На dev-сервере
php console.php gc:bp:export --iblock-id=25 --format=json --output=/tmp/prod_migration.json

# Переносим файл на prod
scp /tmp/prod_migration.json prod-server:/tmp/

# На prod-сервере
php console.php gc:bp:import --file=/tmp/prod_migration.json --target-infoblocks=25
```

### 3. Массовое развертывание БП
```bash
# Применяем один процесс к нескольким инфоблокам
php console.php gc:bp:import --file=universal_process.json --target-infoblocks=10,11,12,13,14,15
```

## Структура экспорта

### JSON формат (рекомендуется)
```json
{
    "meta": {
        "export_date": "2025-01-04 15:30:45",
        "author": 1,
        "source_iblock": 25,
        "format": "json",
        "version": "1.0",
        "bitrix_version": "24.0.0"
    },
    "templates": [
        {
            "id": 123,
            "name": "Процесс публикации",
            "description": "Автоматическая публикация материалов",
            "template_data": { ... },
            "auto_execute": 1,
            "active": "Y"
        }
    ]
}
```

## Требования

- 1С-Битрикс версия 20.0+
- PHP 7.4+
- Модуль "Бизнес-процессы" должен быть установлен
- Права администратора для использования

## Безопасность

- Все операции требуют прав администратора
- CSRF-защита для веб-форм
- Валидация загружаемых файлов
- Логирование всех операций экспорта/импорта

## Поддержка

Модуль разработан для проекта ROST (Росстат).
Для вопросов и предложений обращайтесь к команде разработки gc.

## Версии

- **1.0.0** - Базовый функционал импорта/экспорта
- **1.1.0** - Добавлена поддержка миграции и CLI-команд