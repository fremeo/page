<?php
namespace fremeo\page;

use fremeo\core\LanguageLinkProvider;
use fremeo\core\Link;
use phploader\CData;

class LanguageLink implements LanguageLinkProvider {
	public function __construct(private CData $db) {}

	/** @param array $page Eine geladene Seite mit LANGUAGE-Daten. */
	public function url(array $page, array $links, string $language): ?string {
		$translation = $page['LANGUAGE']['D'][$language] ?? [];
		$link = $links[$translation['LINK'] ?? ''] ?? null;
		if ($link && ($link['Active'] ?? false)) {
			return SCRIPT_NAME . ltrim((string)($link['FromURL'] ?? ''), '/');
		}
		return null;
	}

	public function resolve(array $urls, string $language): array {
		$seo = $direct = $disabled = $fragments = [];
		$link = new Link($this->db);
		foreach ($urls as $url) {
			$parts = parse_url($url);
			if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) continue;
			$fragments[$url] = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
			$path = $parts['path'] ?? '';
			if (str_starts_with($path, '/')) {
				if (!str_starts_with($path, SCRIPT_NAME)) continue;
				$path = substr($path, strlen(SCRIPT_NAME));
			}
			if (isset($parts['query'])) {
				parse_str($parts['query'], $query);
				$request = $query['R'] ?? [];
				if (($path === '' || $path === 'index.php') && ($request['Page'] ?? '') === 'frontend__page'
					&& ($request['ModuleId'] ?? '') === 'fremeo/page' && is_string($request['Id'] ?? null)) {
					$direct[$url] = $request['Id'];
				}
			} elseif ($path !== 'index.php') {
				$seo[$url] = $link->id(rtrim($path, '/'));
			}
		}
		$seoLinks = $seo ? ($link->getById(array_values(array_unique($seo)))['LINK']['D'] ?? []) : [];
		foreach ($seo as $url => $id) {
			$row = $seoLinks[$id] ?? null;
			if (!$row) continue;
			parse_str((string)($row['ToURL'] ?? ''), $query);
			$request = $query['R'] ?? [];
			if (($request['Page'] ?? '') === 'frontend__page' && in_array($request['ModuleId'] ?? '', ['', 'fremeo/page', 'papp/page'], true)
				&& is_string($request['Id'] ?? null)) {
				$direct[$url] = $request['Id'];
				if (!($row['Active'] ?? false)) $disabled[$url] = true;
			}
		}
		if (!$direct) return [];
		$filter['PAGE']['W'][0]['ID'] = array_values(array_unique(array_values($direct)));
		$filter['PAGE']['LANGUAGE'] = [];
		$this->db->get_object($data, $filter);
		$pages = $data['PAGE']['D'] ?? [];
		$linkIds = [];
		foreach ($pages as $page) {
			foreach ($page['LANGUAGE']['D'] ?? [] as $translation) {
				if (!empty($translation['LINK'])) $linkIds[] = $translation['LINK'];
			}
		}
		$links = $linkIds ? ($link->getById(array_values(array_unique($linkIds)))['LINK']['D'] ?? []) : [];
		$result = [];
		foreach ($direct as $url => $id) {
			$page = $pages[$id] ?? [];
			$selected = $page['LANGUAGE']['D'][$language] ?? [];
			$english = $page['LANGUAGE']['D']['EN'] ?? [];
			$available = static fn ($row) => ($row['Active'] ?? false) && array_key_exists('Text', $row);
			$target = !isset($disabled[$url]) && ($page['Active'] ?? false) && ($available($selected) || $available($english))
				? $this->url($page, $links, $language) : null;
			$result[$url] = $target !== null ? $target . $fragments[$url] : null;
		}
		return $result;
	}
}
