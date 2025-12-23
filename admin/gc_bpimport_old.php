<?php
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_before.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_after.php");

use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Main\Web\Json;
use Bitrix\Iblock;
use Bitrix\Bizproc;

if (!$USER->IsAdmin()) {
    $APPLICATION->AuthForm(GetMessage("ACCESS_DENIED"));
}

Loader::includeModule('iblock');
Loader::includeModule('bizproc');

$APPLICATION->SetTitle(GetMessage("gc_BPIMPORT_TITLE"));

$request = Application::getInstance()->getContext()->getRequest();
$step = $request->get('step') ?: 1;
$error = '';
$success = '';
$uploadedFile = '';
$selectedInfoblocks = array();

if ($request->isPost() && check_bitrix_sessid()) {
    if ($step == 1 && isset($_FILES['bp_file'])) {
        // Обработка загрузки файла
        $uploadError = $_FILES['bp_file']['error'];
        $fileName = $_FILES['bp_file']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if ($uploadError == 0 && $fileExt == 'bp') {
            $uploadDir = $_SERVER["DOCUMENT_ROOT"] . "/upload/gc_bpimport/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileName = md5(time()) . '.bp';
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['bp_file']['tmp_name'], $filePath)) {
                // Проверяем формат файла
                $content = file_get_contents($filePath);
                if ($content === false) {
                    $error = "Ошибка чтения файла";
                    unlink($filePath);
                } else {
                    $data = @unserialize($content);
                    
                    // Проверяем, что это массив и содержит нужные ключи для БП
                    if ($data !== false && is_array($data) && 
                        (isset($data['DOCUMENT_TYPE']) || isset($data['TEMPLATE']) || isset($data['NAME']))) {
                        $fileName = basename($filePath);
                        $uploadedFile = $fileName;
                        $step = 2;
                        $success = GetMessage("gc_BPIMPORT_FILE_UPLOADED");
                    } else {
                        $error = GetMessage("gc_BPIMPORT_ERROR_FILE_FORMAT");
                        unlink($filePath);
                    }
                }
            } else {
                $error = GetMessage("gc_BPIMPORT_ERROR_FILE_UPLOAD");
            }
        } else {
            $error = GetMessage("gc_BPIMPORT_ERROR_FILE_UPLOAD");
        }
    } elseif ($step == 2 && $request->get('uploaded_file')) {
        $uploadedFile = $request->get('uploaded_file');
        $selectedInfoblocks = $request->get('infoblocks') ?: array();
        
        if (empty($selectedInfoblocks)) {
            $error = GetMessage("gc_BPIMPORT_ERROR_NO_INFOBLOCKS");
        } else {
            $step = 3;
        }
    } elseif ($step == 3 && $request->get('uploaded_file') && $request->get('infoblocks')) {
        $uploadedFile = $request->get('uploaded_file');
        $selectedInfoblocks = $request->get('infoblocks');
        
        // Выполняем импорт
        $filePath = $_SERVER["DOCUMENT_ROOT"] . "/upload/gc_bpimport/" . $uploadedFile;
        if (file_exists($filePath)) {
            $content = file_get_contents($filePath);
            $bpData = unserialize($content);
            
            $importedCount = 0;
            $errors = array();
            
            foreach ($selectedInfoblocks as $iblockId) {
                try {
                    // Модифицируем данные БП для текущего инфоблока
                    $modifiedBpData = $bpData;
                    
                    // Заменяем DOCUMENT_TYPE и IBLOCK_ID
                    if (isset($modifiedBpData['DOCUMENT_TYPE'])) {
                        $modifiedBpData['DOCUMENT_TYPE'] = array('iblock', 'CIBlockDocument', 'iblock_' . $iblockId);
                    }
                    
                    // Рекурсивно заменяем все упоминания IBLOCK_ID в массиве
                    $modifiedBpData = replaceIblockIdInArray($modifiedBpData, $iblockId);
                    
                    // Импортируем БП через Bitrix API
                    if (class_exists('CBPWorkflowTemplateLoader')) {
                        $templateId = CBPWorkflowTemplateLoader::ImportTemplate($modifiedBpData);
                        
                        if ($templateId) {
                            $importedCount++;
                        } else {
                            $errors[] = "Ошибка импорта в инфоблок ID: " . $iblockId;
                        }
                    } else {
                        $errors[] = "Модуль бизнес-процессов недоступен";
                        break;
                    }
                } catch (Exception $e) {
                    $errors[] = "Ошибка импорта в инфоблок ID: " . $iblockId . " - " . $e->getMessage();
                }
            }
            
            if ($importedCount > 0) {
                $success = sprintf("Успешно импортировано в %d инфоблоков", $importedCount);
            }
            
            if (!empty($errors)) {
                $error = implode('<br>', $errors);
            }
            
            // Удаляем временный файл
            unlink($filePath);
            $step = 1;
            $uploadedFile = '';
        }
    }
}

// Функция для рекурсивной замены IBLOCK_ID в массиве
function replaceIblockIdInArray($array, $newIblockId) {
    foreach ($array as $key => $value) {
        if (is_array($value)) {
            $array[$key] = replaceIblockIdInArray($value, $newIblockId);
        } elseif ($key == 'IBLOCK_ID' || $key == 'IblockId') {
            $array[$key] = $newIblockId;
        } elseif (is_string($value) && strpos($value, 'iblock_') === 0) {
            $array[$key] = 'iblock_' . $newIblockId;
        }
    }
    return $array;
}

// Получаем список инфоблоков
$infoblocks = array();
if ($step >= 2) {
    $rsIblock = CIBlock::GetList(
        array('SORT' => 'ASC', 'NAME' => 'ASC'),
        array('ACTIVE' => 'Y'),
        false
    );
    
    while ($arIblock = $rsIblock->Fetch()) {
        $infoblocks[] = $arIblock;
    }
}
?>

<form method="post" enctype="multipart/form-data" name="gc_bpimport_form">
    <?= bitrix_sessid_post() ?>
    <input type="hidden" name="step" value="<?= htmlspecialchars($step) ?>">
    <?php if ($uploadedFile): ?>
        <input type="hidden" name="uploaded_file" value="<?= htmlspecialchars($uploadedFile) ?>">
    <?php endif; ?>
    
    <?php if ($selectedInfoblocks): ?>
        <?php foreach ($selectedInfoblocks as $iblockId): ?>
            <input type="hidden" name="infoblocks[]" value="<?= htmlspecialchars($iblockId) ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="adm-info-message-wrap adm-info-message-red">
            <div class="adm-info-message">
                <div class="adm-info-message-title"><?= $error ?></div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="adm-info-message-wrap adm-info-message-green">
            <div class="adm-info-message">
                <div class="adm-info-message-title"><?= $success ?></div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($step == 1): ?>
        <h3><?= GetMessage("gc_BPIMPORT_STEP1") ?></h3>
        <div class="adm-detail-content-wrap">
            <div class="adm-detail-content">
                <div class="adm-detail-content-item-block">
                    <table class="adm-detail-content-table edit-table">
                        <tr>
                            <td class="adm-detail-content-cell-l" width="40%">
                                <label for="bp_file"><?= GetMessage("gc_BPIMPORT_UPLOAD_FILE") ?>:</label>
                            </td>
                            <td class="adm-detail-content-cell-r" width="60%">
                                <input type="file" name="bp_file" id="bp_file" accept=".bp" required>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="adm-detail-content-item-block">
                    <input type="submit" value="<?= GetMessage("gc_BPIMPORT_NEXT") ?>" class="adm-btn-save">
                </div>
            </div>
        </div>

    <?php elseif ($step == 2): ?>
        <h3><?= GetMessage("gc_BPIMPORT_STEP2") ?></h3>
        <div class="adm-detail-content-wrap">
            <div class="adm-detail-content">
                <div class="adm-detail-content-item-block">
                    <table class="adm-detail-content-table edit-table">
                        <tr>
                            <td class="adm-detail-content-cell-l" width="40%">
                                <?= GetMessage("gc_BPIMPORT_SELECT_INFOBLOCKS") ?>:
                            </td>
                            <td class="adm-detail-content-cell-r" width="60%">
                                <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px;">
                                    <div style="margin-bottom: 10px;">
                                        <input type="checkbox" id="select_all">
                                        <label for="select_all"><strong>Выбрать все</strong></label>
                                    </div>
                                    <?php foreach ($infoblocks as $iblock): ?>
                                        <div style="margin-bottom: 5px;">
                                            <input type="checkbox" name="infoblocks[]" value="<?= $iblock['ID'] ?>" id="iblock_<?= $iblock['ID'] ?>" class="iblock-checkbox">
                                            <label for="iblock_<?= $iblock['ID'] ?>">[<?= $iblock['ID'] ?>] <?= htmlspecialchars($iblock['NAME']) ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div style="margin-top: 10px; font-size: 11px; color: #666;">
                                    Выбрано: <span id="selected-count">0</span> инфоблоков
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="adm-detail-content-item-block">
                    <input type="button" value="<?= GetMessage("gc_BPIMPORT_BACK") ?>" class="adm-btn" onclick="location.href='?'">
                    <input type="submit" value="<?= GetMessage("gc_BPIMPORT_IMPORT_BUTTON") ?>" class="adm-btn-save">
                </div>
            </div>
        </div>

    <?php elseif ($step == 3): ?>
        <h3><?= GetMessage("gc_BPIMPORT_STEP3") ?></h3>
        <div class="adm-detail-content-wrap">
            <div class="adm-detail-content">
                <div class="adm-detail-content-item-block">
                    <p>Импорт выполнен</p>
                    <input type="button" value="Начать заново" class="adm-btn-save" onclick="location.href='?'">
                </div>
            </div>
        </div>
    <?php endif; ?>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Обработка "Выбрать все"
    const selectAllCheckbox = document.getElementById('select_all');
    const iblockCheckboxes = document.querySelectorAll('.iblock-checkbox');
    const selectedCountSpan = document.getElementById('selected-count');
    
    if (selectAllCheckbox && iblockCheckboxes.length > 0) {
        selectAllCheckbox.addEventListener('change', function() {
            iblockCheckboxes.forEach(function(checkbox) {
                checkbox.checked = selectAllCheckbox.checked;
            });
            updateSelectedCount();
        });
        
        iblockCheckboxes.forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                updateSelectAllState();
                updateSelectedCount();
            });
        });
        
        function updateSelectAllState() {
            const checkedCount = document.querySelectorAll('.iblock-checkbox:checked').length;
            selectAllCheckbox.checked = checkedCount === iblockCheckboxes.length;
            selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < iblockCheckboxes.length;
        }
        
        function updateSelectedCount() {
            const checkedCount = document.querySelectorAll('.iblock-checkbox:checked').length;
            if (selectedCountSpan) {
                selectedCountSpan.textContent = checkedCount;
            }
        }
        
        // Инициализация счетчика
        updateSelectedCount();
        updateSelectAllState();
    }
    
    // Валидация формы
    const form = document.querySelector('form[name="gc_bpimport_form"]');
    if (form) {
        form.addEventListener('submit', function(e) {
            const step = document.querySelector('input[name="step"]').value;
            
            if (step == '2') {
                const checkedBoxes = document.querySelectorAll('.iblock-checkbox:checked');
                if (checkedBoxes.length === 0) {
                    alert('Выберите хотя бы один инфоблок для импорта');
                    e.preventDefault();
                    return false;
                }
            }
        });
    }
});
</script>

<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_admin.php");
?>