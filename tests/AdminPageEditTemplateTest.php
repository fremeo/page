<?php
namespace fremeo\page\tests;

use fremeo\core\Container;
use fremeo\core\Security;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminPageEditTemplateTest extends TestCase {
	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testLanguageFieldsAndFooterUseRegisteredPaths(): void {
		if (!defined('SCRIPT_NAME')) define('SCRIPT_NAME', '/test/');
		require_once __DIR__ . '/../../core/system/core/smarty_plugin/compiler.i18n.php';
		$tmp = sys_get_temp_dir() . '/fremeo_page_edit_' . bin2hex(random_bytes(6));
		mkdir($tmp);
		try {
			$C = new Container();
			$security = new Security();
			$C->set('Security', $security);
			$smarty = new \Smarty();
			$smarty->setCompileDir($tmp);
			$smarty->setTemplateDir(__DIR__ . '/../../core/system/template');
			$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED & ~E_USER_DEPRECATED;
			$data = [
				'C' => $C,
				'R' => ['PageLanguages' => ['EN', 'DE', 'FR'], 'PageLanguage' => 'DE', 'Info' => []],
				'PAGE' => ['D' => ['p1' => ['Active' => 1, 'Follow' => 1, 'LANGUAGE' => ['D' => [
					'DE' => ['Active' => 1, 'Title' => 'Deutsch', 'Text' => '{if $D.a && $D.b > 1}<textarea name="D[x]"></textarea>{/if}'],
					'EN' => ['Active' => 1, 'Title' => 'English', 'Text' => '<p>Hello &amp; welcome</p>'],
				]]]]],
			];
			$core = __DIR__ . '/../../core/system/template/';
			foreach (['de' => 'Speichern', 'en' => 'Save'] as $locale => $save) {
				$data['R']['PageLanguageNames'] = $locale === 'de'
					? ['EN' => 'Englisch', 'DE' => 'Deutsch', 'FR' => 'Französisch']
					: ['EN' => 'English', 'DE' => 'German', 'FR' => 'French'];
				$smarty->assign('D', $data);
				$groups = array_merge(require $core . "language/$locale.php", require __DIR__ . "/../system/template/language/$locale.php");
				$plugin = new \Smarty_I18n($locale, static function ($key) use ($groups) {
					foreach ($groups as $texts) if (array_key_exists($key, $texts)) return $texts[$key];
					throw new \RuntimeException("Unknown language key: $key");
				});
				$smarty->unregisterPlugin(\Smarty::PLUGIN_COMPILER, 'i18n');
				$smarty->registerPlugin(\Smarty::PLUGIN_COMPILER, 'i18n', [$plugin, 'compile']);
				$smarty->compile_id = $locale;
				$html = $smarty->fetch('extends:' . $core . 'index__index.tpl|' . $core . 'index__admin.tpl|' . __DIR__ . '/../system/template/admin__page.edit.tpl|' . $core . 'include/input.tpl');
				$this->assertStringContainsString('value="DE" selected>' . ($locale === 'de' ? 'Deutsch' : 'German') . '</option>', $html);
				$this->assertStringContainsString('value="EN">' . ($locale === 'de' ? 'Englisch' : 'English') . '</option>', $html);
				$this->assertStringContainsString('value="FR">' . ($locale === 'de' ? 'Französisch' : 'French') . '</option>', $html);
				$this->assertStringContainsString('id="page-language" aria-label="' . ($locale === 'de' ? 'Sprache' : 'Language') . '"', $html);
				$this->assertStringNotContainsString('<label>Sprache', $html);
				$this->assertStringNotContainsString('<label>Language', $html);
				$this->assertStringContainsString('data-language="FR" data-new-link="1" hidden', $html);
				$this->assertStringContainsString('data-language="DE" data-new-link="1"', $html);
				$this->assertStringContainsString('form="page-edit-form" class="btn btn-primary btn-sm">' . $save . '</button>', $html);
				$this->assertStringContainsString('name="R[ACTION]" value="save"', $html);
				$document = new \DOMDocument();
				@$document->loadHTML('<?xml encoding="UTF-8">' . $html);
				$xpath = new \DOMXPath($document);
				$editors = $xpath->query('//div[@data-language="DE"]//textarea');
				$this->assertCount(1, $editors);
				$this->assertSame($data['PAGE']['D']['p1']['LANGUAGE']['D']['DE']['Text'], $editors->item(0)->textContent);
				$editors = $xpath->query('//div[@data-language="EN"]//textarea');
				$this->assertCount(1, $editors);
				$this->assertSame($data['PAGE']['D']['p1']['LANGUAGE']['D']['EN']['Text'], $editors->item(0)->textContent);
				foreach (['EN', 'DE', 'FR'] as $language) {
					$name = $security->registerSecurityD("D[PAGE][D][p1][LANGUAGE][D][$language][Title]");
					$this->assertStringContainsString('name="' . $name . '"', $html);
				}
			}
		} finally {
			(new Filesystem())->remove($tmp);
		}
	}
}
