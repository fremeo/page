<?php
$id = $R['Id'] ?? null;
if (!is_string($id) || $id === '') {
	http_response_code(404);
	return;
}

$F['PAGE']['W'][0]['ID'] = [$id];
$F['PAGE']['W'][0]['Active'] = 1;
$F['PAGE']['LANGUAGE'] = [];
$C['fremeo/page']['CData']->get_object($D, $F);
unset($F['PAGE']);
$page = $D['PAGE']['D'][$id] ?? null;
if (!$page || !($page['Active'] ?? false)) {
	http_response_code(404);
	unset($D['PAGE']);
	return;
}

$languages = $R['Frontend']['languages'] ?? ['EN'];
$requested = strtoupper((string)($R['LanguageId'] ?? $R['Frontend']['language'] ?? 'EN'));
$choice = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
	&& ($_POST['R']['ACTION'] ?? '') === 'frontend-language'
	&& !($R['Frontend']['language_error'] ?? false);
if ($choice) $requested = $R['Frontend']['language'];

$links = [];
foreach ($page['LANGUAGE']['D'] ?? [] as $language => $translation) {
	if (!empty($translation['LINK'])) {
		$links[$language] = $translation['LINK'];
	}
}
$linkRows = $links ? ($C['Link']->getById(array_values($links))['LINK']['D'] ?? []) : [];
$url = static fn (string $language): ?string => $C['fremeo/page']['LanguageLink']->url($page, $linkRows, $language);

if (($requested !== 'EN' && !in_array($requested, $languages, true)) || $url($requested) === null) {
	http_response_code(404);
	unset($D['PAGE']);
	return;
}
if ($choice) {
	header('Location: ' . $url($requested), true, 303);
	exit;
}

$translation = $page['LANGUAGE']['D'][$requested] ?? null;
$contentLanguage = $requested;
if (!$translation || !($translation['Active'] ?? false) || !array_key_exists('Text', $translation)) {
	$contentLanguage = 'EN';
	$translation = $page['LANGUAGE']['D']['EN'] ?? null;
}
if (!$translation || !($translation['Active'] ?? false) || !array_key_exists('Text', $translation)) {
	http_response_code(404);
	unset($D['PAGE']);
	return;
}

$_SESSION['FrontendLanguage'] = ['User' => $D['SESSION']['UserId'] ?? null, 'Language' => $requested];
$R['Frontend']['language'] = $requested;
$R['PageContentLanguage'] = $contentLanguage;
$C['LanguageVariable']->configure($C['Smarty'], $_theme, $requested, 'EN');
$D['PAGE']['D'][$id]['LANGUAGE']['D'] = [$contentLanguage => $translation];
$C['Smarty']->assign('D', $D);
$D['PAGE']['D'][$id]['LANGUAGE']['D'][$contentLanguage]['Text'] = $C['Smarty']->fetch('string:' . ($translation['Text'] ?? ''));
