{block name="inner_body"}
	{if $D.R.Msg|default:''}<div class="alert alert-success">{$D.R.Msg|escape}</div>{/if}
	{foreach $D.R.Info|default:[] as $info}<div class="alert alert-warning">{$info|escape}</div>{/foreach}
	{capture assign=seoPlaceholder}{i18n key="page_seo_placeholder"}{/capture}
	<form method="post" id="page-edit-form">
		<input type="hidden" name="R[ACTION]" value="save">
		<input type="hidden" name="R[Page]" value="admin__page.edit">
		<input type="hidden" name="R[ModuleId]" value="fremeo/page">
		{foreach from=$D.PAGE.D|default:[] key="kPAG" item="PAG"}
			<input type="hidden" name="R[Id]" value="{$kPAG|escape}">
			<div class="d-flex justify-content-between align-items-center gap-3 mb-3">
				<h1 class="h4 mb-0"><i class="far fa-file-alt me-1"></i> {i18n key="page_edit"} <small class="text-muted">{$kPAG|escape}</small></h1>
				{capture assign=pageLanguageLabel}{i18n key="page_language"}{/capture}
				<select class="form-select w-auto" id="page-language" aria-label="{$pageLanguageLabel|escape}">
					{foreach $D.R.PageLanguages as $language}
						<option value="{$language|escape}"{if $language == $D.R.PageLanguage} selected{/if}>{$D.R.PageLanguageNames[$language]|escape}</option>
					{/foreach}
				</select>
			</div>
			<table class="table">
				<tr><td style="width:12rem">{i18n key="page_active"}</td><td>{input p=['name'=>"D[PAGE][D][{$kPAG}][Active]", 'value'=>$PAG.Active|default:0, 'type'=>'checkbox']}</td></tr>
				<tr><td>{i18n key="page_follow"}</td><td>{input p=['name'=>"D[PAGE][D][{$kPAG}][Follow]", 'value'=>$PAG.Follow|default:0, 'type'=>'checkbox']} {i18n key="page_follow_help"}</td></tr>
			</table>
			{foreach $D.R.PageLanguages as $language}
				{$L = $PAG.LANGUAGE.D[$language]|default:[]}
				{$link = $D.LINK.D[$L.LINK|default:'']|default:[]}
				<div class="page-language-fields" data-language="{$language|escape}" data-new-link="{if $link}0{else}1{/if}"{if $language != $D.R.PageLanguage} hidden{/if}>
					<table class="table">
						<tr><td style="width:12rem">{i18n key="page_active"}</td><td>{input p=['name'=>"D[PAGE][D][{$kPAG}][LANGUAGE][D][{$language}][Active]", 'value'=>$L.Active|default:0, 'type'=>'checkbox']}</td></tr>
						<tr><td>{i18n key="page_seo_url"}</td><td>
							{input p=['name'=>"D[PAGE][D][{$kPAG}][LANGUAGE][D][{$language}][FromURL]", 'id'=>"page-seo-{$kPAG}-{$language}", 'value'=>$link.FromURL|default:''|escape, 'placeholder'=>$seoPlaceholder|escape]}
							{if $link && !($link.FromURL|default:'')}<span class="badge text-bg-success">{i18n key="page_home"}</span>{/if}
							<small class="text-muted d-block">{i18n key="page_seo_help"}</small>
						</td></tr>
						<tr><td>{i18n key="page_title"}</td><td>{input p=['name'=>"D[PAGE][D][{$kPAG}][LANGUAGE][D][{$language}][Title]", 'id'=>"page-title-{$kPAG}-{$language}", 'value'=>$L.Title|default:''|escape]}</td></tr>
						<tr><td>{i18n key="page_text"}</td><td>{input p=['name'=>"D[PAGE][D][{$kPAG}][LANGUAGE][D][{$language}][Text]", 'type'=>'wysiwyg', 'style'=>'height:300px', 'value'=>$L.Text|default:''|escape]}</td></tr>
					</table>
				</div>
			{/foreach}
		{/foreach}
	</form>
	{literal}
	<script>
		(function() {
			var selector = document.getElementById('page-language');
			var panels = document.querySelectorAll('.page-language-fields');
			if (selector) selector.addEventListener('change', function() {
				panels.forEach(function(panel) { panel.hidden = panel.dataset.language !== selector.value; });
			});
			panels.forEach(function(panel) {
				if (panel.dataset.newLink !== '1') return;
				var title = panel.querySelector('[id^="page-title-"]'), seo = panel.querySelector('[id^="page-seo-"]');
				if (!title || !seo) return;
				var map = {'ä':'a','ö':'o','ü':'u','ß':'ss','é':'e','è':'e','ê':'e','à':'a','â':'a','á':'a','ô':'o','ó':'o','û':'u','ú':'u','î':'i','í':'i','ç':'c','ñ':'n'};
				var auto = !seo.value;
				seo.addEventListener('input', function() { auto = !seo.value; });
				title.addEventListener('input', function() {
					if (!auto) return;
					seo.value = title.value.toLowerCase().replace(/[äöüßéèêàâáôóûúîíçñ]/g, function(c) { return map[c]; })
						.replace(/[^a-z0-9\/._-]+/g, '_').replace(/_+/g, '_').replace(/_*\/+_*/g, '/').replace(/^[\/_.-]+|[\/_.-]+$/g, '');
					input_onmouseout(seo);
				});
			});
		})();
	</script>
	{/literal}
{/block}

{block name="inner_footer"}
	<div class="bg-body-tertiary border-top p-2 d-flex gap-2">
		<button type="submit" form="page-edit-form" class="btn btn-primary btn-sm">{i18n key="page_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__page.list&amp;R[ModuleId]=fremeo/page">{i18n key="page_back"}</a>
	</div>
{/block}
