<?php
namespace fremeo\page\tests;

use fremeo\core\Link;
use PHPUnit\Framework\TestCase;
use phploader\CData;
use Symfony\Component\Filesystem\Filesystem;

class FrontendPageLanguageTest extends TestCase {
	private string $tmp;
	private CData $db;
	private $server;
	private string $base;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/fremeo_page_http_' . bin2hex(random_bytes(6));
		mkdir($this->tmp);
		$this->db = new CData(['DB' => ['FILENAME' => $this->tmp . '/page.db', 'FILENAME_C' => $this->tmp . '/page_c.db']]);
		$this->db->registerPattern([
			'LINK' => ['Active' => ['Type' => 'checkbox'], 'FromURL' => ['Type' => 'text'], 'ToURL' => ['Type' => 'text']],
			'PAGE' => [
				'Active' => ['Type' => 'checkbox'], 'Follow' => ['Type' => 'checkbox'],
				'D' => ['LANGUAGE' => ['Active' => ['Type' => 'checkbox'], 'Title' => ['Type' => 'text'], 'Text' => ['Type' => 'text'], 'LINK' => ['Type' => 'id']]],
			],
		]);
		$link = new Link($this->db);
		$en = $link->createOne('english', 'frontend__page', 'fremeo/page', 'R[Id]=p1&R[LanguageId]=EN');
		$de = $link->createOne('deutsch', 'frontend__page', 'fremeo/page', 'R[Id]=p1&R[LanguageId]=DE');
		$legacy = $link->createOne('agb', 'frontend__page', 'papp/page', 'R[Id]=p2&R[LanguageId]=DE');
		$fr4 = $link->createOne('francais', 'frontend__page', 'fremeo/page', 'R[Id]=p4&R[LanguageId]=FR');
		$fr5 = $link->createOne('francais-sans-texte', 'frontend__page', 'fremeo/page', 'R[Id]=p5&R[LanguageId]=FR');
		$en6 = $link->createOne('six', 'frontend__page', 'fremeo/page', 'R[Id]=p6&R[LanguageId]=EN');
		$data = ['PAGE' => ['D' => [
			'p1' => ['Active' => 1, 'Follow' => 1, 'LANGUAGE' => ['D' => [
				'EN' => ['Active' => 1, 'Text' => 'English content', 'LINK' => $en],
				'DE' => ['Active' => 1, 'Text' => 'Deutscher Inhalt', 'LINK' => $de],
			]]],
			'p2' => ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Active' => 1, 'Text' => 'Nur Deutsch', 'LINK' => $legacy]]]],
			'p3' => ['Active' => 0, 'LANGUAGE' => ['D' => ['EN' => ['Active' => 1, 'Text' => 'Nicht veröffentlicht']]]],
			'p4' => ['Active' => 1, 'LANGUAGE' => ['D' => [
				'EN' => ['Active' => 1, 'Text' => 'English content'],
				'FR' => ['Active' => 0, 'Text' => 'Nicht veröffentlichter Text', 'LINK' => $fr4],
			]]],
			'p5' => ['Active' => 1, 'LANGUAGE' => ['D' => [
				'EN' => ['Active' => 1, 'Text' => 'English content'],
				'FR' => ['Active' => 1, 'Title' => 'Sans contenu', 'LINK' => $fr5],
			]]],
			'p6' => ['Active' => 1, 'LANGUAGE' => ['D' => ['EN' => ['Active' => 1, 'Text' => 'Page {$D.R.Id}', 'LINK' => $en6]]]],
		]]];
		$this->db->set_object($data);
		$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
		if (!$socket) throw new \RuntimeException($error, $errno);
		$address = stream_socket_get_name($socket, false);
		fclose($socket);
		$this->base = 'http://' . $address . '/';
		$command = [PHP_BINARY, '-S', $address, __DIR__ . '/fixtures/frontend-language-router.php'];
		$env = array_merge(getenv(), ['FREMEO_PAGE_TEST_DB' => $this->tmp]);
		$this->server = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', $this->tmp . '/server.log', 'a'], 2 => ['file', $this->tmp . '/server.log', 'a']], $pipes, null, $env);
		if (!is_resource($this->server)) throw new \RuntimeException('Testserver konnte nicht gestartet werden.');
		fclose($pipes[0]);
		for ($i = 0; $i < 50; $i++) {
			$connection = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
			if ($connection) { fclose($connection); return; }
			usleep(100000);
		}
		throw new \RuntimeException('Testserver antwortet nicht: ' . file_get_contents($this->tmp . '/server.log') . ' ' . json_encode(proc_get_status($this->server)));
	}

	protected function tearDown(): void {
		if (is_resource($this->server)) {
			proc_terminate($this->server);
			proc_close($this->server);
		}
		unset($this->db);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function request(array $request, ?string $language = null): array {
		$address = parse_url($this->base);
		$connection = stream_socket_client('tcp://' . $address['host'] . ':' . $address['port'], $errno, $error, 5);
		if (!$connection) throw new \RuntimeException($error, $errno);
		$content = $language === null ? '' : http_build_query(['R' => ['ACTION' => 'frontend-language', 'Language' => $language]]);
		$method = $language === null ? 'GET' : 'POST';
		fwrite($connection, $method . ' /?' . http_build_query(['R' => $request]) . " HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\nContent-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($content) . "\r\n\r\n" . $content);
		$response = stream_get_contents($connection);
		fclose($connection);
		[$headers, $body] = explode("\r\n\r\n", $response, 2);
		return [explode("\r\n", $headers), $body];
	}

	public function testSeoLanguageControlsTheContent(): void {
		[$headers, $body] = $this->request(['Id' => 'p1', 'LanguageId' => 'EN', 'SEO_URL' => 'english']);
		$data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
		$this->assertStringContainsString('200', $headers[0]);
		$this->assertSame('EN', $data['R']['Frontend']['language']);
		$this->assertSame('English content', $data['PAGE']['D']['p1']['LANGUAGE']['D']['EN']['Text']);
		$this->assertArrayNotHasKey('DE', $data['PAGE']['D']['p1']['LANGUAGE']['D']);
	}

	public function testMissingTranslationFallsBackWithoutExposingOtherLanguages(): void {
		[$headers, $body] = $this->request(['Id' => 'p5', 'LanguageId' => 'FR']);
		$data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
		$this->assertStringContainsString('200', $headers[0]);
		$this->assertSame('FR', $data['R']['Frontend']['language']);
		$this->assertSame('EN', $data['R']['PageContentLanguage']);
		$this->assertSame('English content', $data['PAGE']['D']['p5']['LANGUAGE']['D']['EN']['Text']);
		$this->assertArrayNotHasKey('FR', $data['PAGE']['D']['p5']['LANGUAGE']['D']);
	}

	public function testLanguageSwitchUsesSeoOrReturns404WithoutRedirect(): void {
		[$headers] = $this->request(['Id' => 'p1', 'LanguageId' => 'DE', 'SEO_URL' => 'deutsch'], 'EN');
		$this->assertStringContainsString('303', $headers[0]);
		$this->assertContains('Location: /test/english', $headers);
		[$headers] = $this->request(['Id' => 'p1', 'LanguageId' => 'DE', 'SEO_URL' => 'deutsch'], 'FR');
		$this->assertStringContainsString('404', $headers[0]);
		$this->assertEmpty(array_filter($headers, static fn ($header) => str_starts_with($header, 'Location:')));
	}

	public function testDisabledFrontendLanguageReturns404WithoutRedirect(): void {
		[$headers] = $this->request(['Id' => 'p1', 'LanguageId' => 'IT', 'SEO_URL' => 'italiano']);
		$this->assertStringContainsString('404', $headers[0]);
		$this->assertEmpty(array_filter($headers, static fn ($header) => str_starts_with($header, 'Location:')));
	}

	public function testSeoForInactiveTranslationFallsBackWithoutRedirectOrLeakingContent(): void {
		[$headers, $body] = $this->request(['Id' => 'p4', 'LanguageId' => 'FR', 'SEO_URL' => 'francais']);
		$this->assertStringContainsString('200', $headers[0]);
		$this->assertEmpty(array_filter($headers, static fn ($header) => str_starts_with($header, 'Location:')));
		$this->assertSame('FR', json_decode($body, true, 512, JSON_THROW_ON_ERROR)['R']['Frontend']['language']);
		$this->assertStringNotContainsString('Nicht veröffentlichter Text', $body);
	}

	public function testMissingDefaultAndInactivePageReturn404(): void {
		foreach (['p2', 'p3', 'missing'] as $id) {
			[$headers, $body] = $this->request(['Id' => $id, 'LanguageId' => 'FR']);
			$this->assertStringContainsString('404', $headers[0]);
			$this->assertNull(json_decode($body, true, 512, JSON_THROW_ON_ERROR)['PAGE']);
		}
	}

	public function testLanguageLinkProviderResolvesMenusAndPreservesFallbackLanguage(): void {
		if (!defined('SCRIPT_NAME')) define('SCRIPT_NAME', '/test/');
		$provider = new \fremeo\page\LanguageLink($this->db);
		$parameter = '/test/?' . http_build_query(['R' => ['Page' => 'frontend__page', 'ModuleId' => 'fremeo/page', 'Id' => 'p1']]);
		$missing = '/test/?' . http_build_query(['R' => ['Page' => 'frontend__page', 'ModuleId' => 'fremeo/page', 'Id' => 'p2']]);
		$inactive = '/test/?' . http_build_query(['R' => ['Page' => 'frontend__page', 'ModuleId' => 'fremeo/page', 'Id' => 'p3']]);
		$result = $provider->resolve(['deutsch', '/test/deutsch#section', $parameter, $missing, $inactive, 'agb', 'https://example.com/deutsch', 'other'], 'FR');
		$this->assertNull($result['deutsch']);
		$this->assertNull($result['/test/deutsch#section']);
		$this->assertNull($result[$parameter]);
		$this->assertNull($result[$missing]);
		$this->assertNull($result[$inactive]);
		$this->assertNull($result['agb']);
		$this->assertArrayNotHasKey('https://example.com/deutsch', $result);
		$this->assertArrayNotHasKey('other', $result);
		$this->assertSame('/test/english', $provider->resolve(['deutsch'], 'EN')['deutsch']);
		$this->assertSame('/test/deutsch', $provider->resolve(['english'], 'DE')['english']);
		$this->assertSame('/test/agb', $provider->resolve(['agb'], 'DE')['agb']);
		$this->assertNull($provider->resolve(['agb'], 'EN')['agb']);
	}

	public function testMenuLinkKeepsRequestedLanguageWhenShowingEnglishFallback(): void {
		if (!defined('SCRIPT_NAME')) define('SCRIPT_NAME', '/test/');
		$url = (new \fremeo\page\LanguageLink($this->db))->resolve(['francais-sans-texte'], 'FR')['francais-sans-texte'];
		$this->assertSame('/test/francais-sans-texte', $url);
		[$headers, $body] = $this->request(['Id' => 'p5', 'LanguageId' => 'FR', 'SEO_URL' => 'francais-sans-texte']);
		$response = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
		$this->assertStringContainsString('200', $headers[0]);
		$this->assertSame('FR', $response['R']['Frontend']['language']);
		$this->assertSame('EN', $response['R']['PageContentLanguage']);
	}

	public function testLanguageLinkDoesNotReactivateDisabledSeoLinks(): void {
		if (!defined('SCRIPT_NAME')) define('SCRIPT_NAME', '/test/');
		$id = (new Link($this->db))->id('deutsch');
		$data = ['LINK' => ['D' => [$id => ['Active' => 0]]]];
		$this->db->set_object($data);
		$result = (new \fremeo\page\LanguageLink($this->db))->resolve(['deutsch'], 'EN');
		$this->assertArrayHasKey('deutsch', $result);
		$this->assertNull($result['deutsch']);
	}

	public function testHomePageSeoLinkIsResolved(): void {
		if (!defined('SCRIPT_NAME')) define('SCRIPT_NAME', '/test/');
		$id = (new Link($this->db))->createOne('', 'frontend__page', 'fremeo/page', 'R[Id]=p1&R[LanguageId]=DE');
		$data = ['PAGE' => ['D' => ['p1' => ['LANGUAGE' => ['D' => ['DE' => ['LINK' => $id]]]]]]];
		$this->db->set_object($data);
		$result = (new \fremeo\page\LanguageLink($this->db))->resolve(['/test/'], 'EN');
		$this->assertSame('/test/english', $result['/test/']);
		$this->assertSame('/test/', (new \fremeo\page\LanguageLink($this->db))->resolve(['english'], 'DE')['english']);
	}

	public function testContentRetainsSmartyDataContext(): void {
		[$headers, $body] = $this->request(['Id' => 'p6', 'LanguageId' => 'EN']);
		$data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
		$this->assertStringContainsString('200', $headers[0]);
		$this->assertSame('Page p6', $data['PAGE']['D']['p6']['LANGUAGE']['D']['EN']['Text']);
	}
}
