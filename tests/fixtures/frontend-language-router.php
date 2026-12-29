<?php
require __DIR__ . '/../bootstrap.php';

use fremeo\core\Link;
use phploader\CData;

define('SCRIPT_NAME', '/test/');
$path = getenv('FREMEO_PAGE_TEST_DB');
$db = new CData(['DB' => ['FILENAME' => $path . '/page.db', 'FILENAME_C' => $path . '/page_c.db']]);
$db->registerPattern([
	'LINK' => ['Active' => ['Type' => 'checkbox'], 'FromURL' => ['Type' => 'text'], 'ToURL' => ['Type' => 'text']],
	'PAGE' => [
		'Active' => ['Type' => 'checkbox'], 'Follow' => ['Type' => 'checkbox'],
		'D' => ['LANGUAGE' => ['Active' => ['Type' => 'checkbox'], 'Title' => ['Type' => 'text'], 'Text' => ['Type' => 'text'], 'LINK' => ['Type' => 'id']]],
	],
]);
$smarty = new Smarty();
$smarty->setCompileDir($path);
$C = [
	'fremeo/page' => ['CData' => $db, 'LanguageLink' => new \fremeo\page\LanguageLink($db)],
	'Link' => new Link($db),
	'Smarty' => $smarty,
	'LanguageVariable' => new class {
		public function configure(Smarty $smarty, array $theme, string $language, string $fallback): void {}
	},
];
$R = $_GET['R'] ?? [];
$R['Frontend'] = ['languages' => ['EN', 'DE', 'FR'], 'language' => $_POST['R']['Language'] ?? 'DE', 'language_error' => false];
$D = ['SESSION' => []];
$D['R'] = &$R;
$F = [];
$_theme = [];
$_SESSION = [];
include __DIR__ . '/../../system/frontend__page.php';
header('Content-Type: application/json');
echo json_encode(['R' => $R, 'PAGE' => $D['PAGE'] ?? null], JSON_THROW_ON_ERROR);
