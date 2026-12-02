<?php
namespace fremeo\page\tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class FrontendPageTemplateTest extends TestCase {
	public function testPageContentIsRenderedWithoutTitleForBothFollowModes(): void {
		$tmp = sys_get_temp_dir() . '/fremeo_page_template_' . bin2hex(random_bytes(6));
		mkdir($tmp);
		try {
			$smarty = new \Smarty();
			$smarty->setCompileDir($tmp);
			$template = 'extends:string:{block name="inner_body"}{/block}|'
				. __DIR__ . '/../system/template/frontend__page.tpl';
			foreach ([1, 0] as $follow) {
				$smarty->assign('D', ['PAGE' => ['D' => ['p1' => [
					'Follow' => $follow,
					'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Seitentitel', 'Text' => '<p>Seiteninhalt</p>']]],
				]]]]);
				$html = $smarty->fetch($template);
				$this->assertStringNotContainsString('Seitentitel', $html);
				$this->assertStringNotContainsString('<h1', $html);
				$this->assertStringNotContainsString('bg-light', $html);
				$this->assertStringContainsString($follow ? 'index, follow' : 'noindex, nofollow', $html);
				$this->assertStringContainsString($follow ? '<p>Seiteninhalt</p>' : base64_encode('<p>Seiteninhalt</p>'), $html);
			}
		} finally {
			(new Filesystem())->remove($tmp);
		}
	}
}
