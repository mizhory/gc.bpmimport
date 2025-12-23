<?php
/**
 * CLI Entry Point for BP Import/Export
 * Usage: php console.php [command] [options]
 * 
 * Examples:
 * php console.php gc:bp:export --iblock-id=1 --format=json
 * php console.php gc:bp:import --file=/path/to/file.json --target-infoblocks=1,2,3
 */

if (php_sapi_name() !== 'cli') {
    die('This script can only be run from command line');
}

$_SERVER["DOCUMENT_ROOT"] = realpath(dirname(__FILE__) . "/../../../../");

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use gc\BPImport\Console\ExportCommand;
use gc\BPImport\Console\ImportCommand;

if (!Loader::includeModule('gc.bpimport')) {
    die("Module gc.bpimport not found\n");
}

function showHelp()
{
    echo "gc BP Import/Export CLI Tool\n\n";
    echo "Available commands:\n";
    echo "  gc:bp:export   Export business processes from iblock\n";
    echo "  gc:bp:import   Import business processes to infoblocks\n";
    echo "  help              Show this help message\n\n";
    
    echo "Export usage:\n";
    echo "  php console.php gc:bp:export --iblock-id=ID [--format=json] [--output=path]\n";
    echo "  Options:\n";
    echo "    --iblock-id     ID of source iblock (required)\n";
    echo "    --format        Export format: json, yaml, bp (default: json)\n";
    echo "    --output        Custom output file path (optional)\n\n";
    
    echo "Import usage:\n";
    echo "  php console.php gc:bp:import --file=path --target-infoblocks=1,2,3\n";
    echo "  Options:\n";
    echo "    --file              Path to import file (required)\n";
    echo "    --target-infoblocks Comma-separated list of target iblock IDs (required)\n\n";
    
    echo "Examples:\n";
    echo "  php console.php gc:bp:export --iblock-id=25 --format=json\n";
    echo "  php console.php gc:bp:import --file=export.json --target-infoblocks=26,27\n";
}

$args = array_slice($argv, 1);

if (empty($args) || in_array($args[0], ['help', '-h', '--help'])) {
    showHelp();
    exit(0);
}

$command = array_shift($args);

switch ($command) {
    case 'gc:bp:export':
        $success = ExportCommand::run($args);
        exit($success ? 0 : 1);
        
    case 'gc:bp:import':
        $success = ImportCommand::run($args);
        exit($success ? 0 : 1);
        
    default:
        echo "Unknown command: $command\n\n";
        showHelp();
        exit(1);
}
?>