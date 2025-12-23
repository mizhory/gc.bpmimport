<?php
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_before.php");

use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Web\Json;
use Bitrix\Iblock;
use Bitrix\Bizproc;

// Подключаем языковые файлы
Loc::loadMessages(__FILE__);

if (!$USER->IsAdmin()) {
    $APPLICATION->AuthForm("ACCESS_DENIED");
}

Loader::includeModule('iblock');
Loader::includeModule('bizproc');

// Пытаемся подключить модуль, если не удается - используем простую обработку
if (!Loader::includeModule('gc.bpimport')) {
    // Подключаем класс напрямую
    require_once($_SERVER["DOCUMENT_ROOT"] . "/local/modules/gc.bpimport/lib/helpers/bpmanager.php");
    if (!class_exists('gc\BPImport\Helpers\BPManager')) {
        die('Модуль gc.bpimport не установлен правильно');
    }
}

use gc\BPImport\Helpers\BPManager;

require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_after.php");

$APPLICATION->SetTitle(Loc::getMessage("gc_BPIMPORT_TITLE"));

$request = Application::getInstance()->getContext()->getRequest();
$activeTab = $request->get('tab') ?: 'import';
$step = intval($request->get('step')) ?: 1;
$error = '';
$success = '';

// Обработка действий
if ($request->isPost() && check_bitrix_sessid()) {
    try {
        $action = $request->get('action');
        
        switch ($action) {
            case 'upload_import':
                if (isset($_FILES['bp_file'])) {
                    $uploadError = $_FILES['bp_file']['error'];
                    $fileName = $_FILES['bp_file']['name'];
                    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    
                    if ($uploadError == 0 && in_array($fileExt, ['bp', 'bpt', 'json', 'yaml', 'yml'])) {
                        $uploadDir = $_SERVER["DOCUMENT_ROOT"] . "/upload/gc_bpimport/";
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        
                        $newFileName = md5(time()) . '.' . $fileExt;
                        $filePath = $uploadDir . $newFileName;
                        
                        if (move_uploaded_file($_FILES['bp_file']['tmp_name'], $filePath)) {
                            $_SESSION['gc_bpimport_file'] = $newFileName;
                            $step = 2;
                            $success = "Файл успешно загружен";
                        } else {
                            $error = "Ошибка загрузки файла";
                        }
                    } else {
                        $error = 'Неподдерживаемый формат файла. Поддерживаются: .bp, .bpt, .json, .yaml, .yml';
                    }
                }
                break;
                
            case 'import_execute':
                $uploadedFile = $_SESSION['gc_bpimport_file'];
                $targetInfoblocks = $request->get('infoblocks') ?: [];
                
                if ($uploadedFile && !empty($targetInfoblocks)) {
                    $filepath = $_SERVER["DOCUMENT_ROOT"] . "/upload/gc_bpimport/" . $uploadedFile;
                    try {
                        $result = BPManager::importToInfoblocks($filepath, $targetInfoblocks, $USER->GetID());
                        
                        if ($result['total_imported'] > 0) {
                            $success = sprintf('Импорт завершен: %d БП импортировано', $result['total_imported']);
                        }
                        
                        if (!empty($result['errors'])) {
                            $error = implode('<br>', $result['errors']);
                        }
                    } catch (Exception $e) {
                        $error = 'Ошибка импорта: ' . $e->getMessage();
                    }
                    
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                    unset($_SESSION['gc_bpimport_file']);
                    $step = 1;
                } else {
                    $error = 'Выберите инфоблоки для импорта';
                }
                break;
                
            case 'export':
                $iblockId = intval($request->get('export_iblock'));
                $format = $request->get('export_format') ?: 'json';
                
                if ($iblockId) {
                    try {
                        $result = BPManager::exportFromIblock($iblockId, $format, $USER->GetID());
                        $success = sprintf(
                            'БП успешно экспортированы: %d шаблонов в файл %s (%.1f KB)',
                            $result['templates_count'],
                            $result['filename'],
                            $result['size'] / 1024
                        );
                        $activeTab = 'storage';
                    } catch (Exception $e) {
                        $error = 'Ошибка экспорта: ' . $e->getMessage();
                    }
                } else {
                    $error = 'Выберите инфоблок для экспорта';
                }
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Получаем данные для форм - все активные инфоблоки
$infoblocks = [];
$rsIblock = CIBlock::GetList(
    array('SORT' => 'ASC', 'NAME' => 'ASC'),
    array('ACTIVE' => 'Y'),
    false
);
while ($arIblock = $rsIblock->Fetch()) {
    $infoblocks[] = $arIblock;
}

try {
    $storedBPs = BPManager::getStoredBPs();
} catch (Exception $e) {
    $storedBPs = [];
}

?>

<style>
.gc-tabs {
    border-bottom: 1px solid #ddd;
    margin-bottom: 20px;
}
.gc-tabs .tab {
    display: inline-block;
    padding: 10px 20px;
    background: #f5f5f5;
    border: 1px solid #ddd;
    border-bottom: none;
    margin-right: 2px;
    cursor: pointer;
    text-decoration: none;
    color: #333;
}
.gc-tabs .tab.active {
    background: #fff;
    border-bottom: 1px solid #fff;
    margin-bottom: -1px;
}
.tab-content {
    display: none;
}
.tab-content.active {
    display: block;
}
</style>

<?php if ($error): ?>
    <div class="adm-info-message-wrap adm-info-message-red">
        <div class="adm-info-message">
            <div class="adm-info-message-title"><?= htmlspecialchars($error) ?></div>
        </div>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="adm-info-message-wrap adm-info-message-green">
        <div class="adm-info-message">
            <div class="adm-info-message-title"><?= htmlspecialchars($success) ?></div>
        </div>
    </div>
<?php endif; ?>

<div class="gc-tabs">
    <a href="?tab=import" class="tab <?= $activeTab == 'import' ? 'active' : '' ?>">Импорт БП</a>
    <a href="?tab=export" class="tab <?= $activeTab == 'export' ? 'active' : '' ?>">Экспорт БП</a>
    <a href="?tab=storage" class="tab <?= $activeTab == 'storage' ? 'active' : '' ?>">Хранилище БП</a>
</div>

<!-- Импорт БП -->
<div class="tab-content <?= $activeTab == 'import' ? 'active' : '' ?>" id="import">
    <?php if ($step == 1 || !isset($_SESSION['gc_bpimport_file'])): ?>
        <h3>Шаг 1: Загрузка файла</h3>
        <form method="post" enctype="multipart/form-data">
            <?= bitrix_sessid_post() ?>
            <table class="adm-detail-content-table edit-table">
                <tr>
                    <td class="adm-detail-content-cell-l" width="40%">
                        <label for="bp_file">Выберите файл:</label>
                    </td>
                    <td class="adm-detail-content-cell-r" width="60%">
                        <input type="file" name="bp_file" id="bp_file" accept=".bp,.bpt,.json,.yaml,.yml" required>
                        <br><small>Поддерживаемые форматы: .bp, .bpt, .json, .yaml, .yml</small>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <input type="hidden" name="action" value="upload_import">
                        <input type="submit" value="Далее" class="adm-btn-save">
                    </td>
                </tr>
            </table>
        </form>
    <?php else: ?>
        <h3>Шаг 2: Выбор инфоблоков</h3>
        <form method="post">
            <?= bitrix_sessid_post() ?>
            <table class="adm-detail-content-table edit-table">
                <tr>
                    <td class="adm-detail-content-cell-l" width="40%">
                        Выберите инфоблоки для импорта:
                    </td>
                    <td class="adm-detail-content-cell-r" width="60%">
                        <input type="text" id="iblock_search" placeholder="Поиск инфоблоков..." style="width: 100%; margin-bottom: 10px; padding: 5px;">
                        <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px;" id="iblock_list">
                            <div style="margin-bottom: 10px;">
                                <input type="checkbox" id="select_all_import" onclick="toggleAllCheckboxes('import_iblock_', this.checked)">
                                <label for="select_all_import"><strong>Выбрать все</strong></label>
                            </div>
                            <?php foreach ($infoblocks as $iblock): ?>
                                <div style="margin-bottom: 5px;" class="iblock-item" data-name="<?= strtolower(htmlspecialchars($iblock['NAME'])) ?>" data-id="<?= $iblock['ID'] ?>">
                                    <input type="checkbox" name="infoblocks[]" value="<?= $iblock['ID'] ?>" id="import_iblock_<?= $iblock['ID'] ?>" class="import-iblock-checkbox">
                                    <label for="import_iblock_<?= $iblock['ID'] ?>">[<?= $iblock['ID'] ?>] <?= htmlspecialchars($iblock['NAME']) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div style="margin-top: 10px; font-size: 11px; color: #666;">
                            Найдено: <span id="found_count"><?= count($infoblocks) ?></span> из <?= count($infoblocks) ?> инфоблоков
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <input type="hidden" name="action" value="import_execute">
                        <input type="button" value="Назад" class="adm-btn" onclick="location.href='?tab=import'">
                        <input type="submit" value="Импортировать" class="adm-btn-save">
                    </td>
                </tr>
            </table>
        </form>
    <?php endif; ?>
</div>

<!-- Экспорт БП -->
<div class="tab-content <?= $activeTab == 'export' ? 'active' : '' ?>" id="export">
    <form method="post">
        <?= bitrix_sessid_post() ?>
        <table class="adm-detail-content-table edit-table">
            <tr>
                <td class="adm-detail-content-cell-l" width="40%">
                    <label for="export_iblock">Выберите инфоблок для экспорта БП:</label>
                </td>
                <td class="adm-detail-content-cell-r" width="60%">
                    <select name="export_iblock" id="export_iblock" required>
                        <option value="">-- Выберите инфоблок --</option>
                        <?php foreach ($infoblocks as $iblock): ?>
                            <option value="<?= $iblock['ID'] ?>">[<?= $iblock['ID'] ?>] <?= htmlspecialchars($iblock['NAME']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td class="adm-detail-content-cell-l">
                    <label for="export_format">Формат экспорта:</label>
                </td>
                <td class="adm-detail-content-cell-r">
                    <input type="radio" name="export_format" value="json" id="format_json" checked>
                    <label for="format_json">JSON (рекомендуется)</label><br>
                    
                    <input type="radio" name="export_format" value="yaml" id="format_yaml">
                    <label for="format_yaml">YAML</label><br>
                    
                    <input type="radio" name="export_format" value="bp" id="format_bp">
                    <label for="format_bp">Битрикс BP</label>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <input type="hidden" name="action" value="export">
                    <input type="submit" value="Экспортировать БП" class="adm-btn-save">
                </td>
            </tr>
        </table>
    </form>
</div>

<!-- Хранилище БП -->
<div class="tab-content <?= $activeTab == 'storage' ? 'active' : '' ?>" id="storage">
    <h3>Хранилище бизнес-процессов</h3>
    
    <?php if (!empty($storedBPs)): ?>
        <table class="adm-list-table">
            <thead>
                <tr class="adm-list-table-header">
                    <td>Файл</td>
                    <td>Дата экспорта</td>
                    <td>Исходный инфоблок</td>
                    <td>Версия</td>
                    <td>Размер</td>
                    <td>Действия</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($storedBPs as $bp): ?>
                    <tr>
                        <td><?= htmlspecialchars($bp['filename']) ?></td>
                        <td><?= date('d.m.Y H:i:s', $bp['modified']) ?></td>
                        <td>
                            <?php if (!empty($bp['metadata']['source_iblock'])): ?>
                                ID: <?= $bp['metadata']['source_iblock'] ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= $bp['metadata']['version'] ?? '-' ?></td>
                        <td><?= number_format($bp['size'] / 1024, 1) ?> KB</td>
                        <td>
                            <a href="?action=download&file=<?= urlencode($bp['filename']) ?>" class="adm-btn">Скачать</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Хранилище пусто. Экспортируйте бизнес-процессы для создания резервных копий.</p>
    <?php endif; ?>
</div>

<?php
// Обработка скачивания файла
if ($request->get('action') === 'download' && $request->get('file')) {
    $filename = $request->get('file');
    $filepath = $_SERVER["DOCUMENT_ROOT"] . BPManager::STORAGE_PATH . $filename;
    
    if (file_exists($filepath)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }
}
?>

<script>
// Live search для инфоблоков
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('iblock_search');
    const foundCountSpan = document.getElementById('found_count');
    const totalCount = <?= count($infoblocks) ?>;
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const items = document.querySelectorAll('.iblock-item');
            let visibleCount = 0;
            
            items.forEach(function(item) {
                const name = item.dataset.name;
                const id = item.dataset.id;
                
                if (name.includes(searchTerm) || id.includes(searchTerm)) {
                    item.style.display = 'block';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            if (foundCountSpan) {
                foundCountSpan.textContent = visibleCount;
            }
        });
    }
});

// Функция для выбора всех чекбоксов
function toggleAllCheckboxes(classPrefix, checked) {
    const checkboxes = document.querySelectorAll('input[type="checkbox"][id^="' + classPrefix + '"]');
    checkboxes.forEach(function(checkbox) {
        const item = checkbox.closest('.iblock-item');
        if (!item || item.style.display !== 'none') {
            checkbox.checked = checked;
        }
    });
}

// Валидация формы импорта
document.addEventListener('DOMContentLoaded', function() {
    const importForm = document.querySelector('form input[name="action"][value="import_execute"]');
    if (importForm) {
        const form = importForm.closest('form');
        form.addEventListener('submit', function(e) {
            const checkedBoxes = document.querySelectorAll('.import-iblock-checkbox:checked');
            if (checkedBoxes.length === 0) {
                alert('Выберите хотя бы один инфоблок для импорта');
                e.preventDefault();
                return false;
            }
        });
    }
});
</script>

<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_admin.php");
?>