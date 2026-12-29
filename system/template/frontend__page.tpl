{block name="inner_body" prepend}
	{$contentLanguage = $D.R.PageContentLanguage|default:($D.R.Frontend.language|default:'EN')}
	{foreach from=$D.PAGE.D key="kPAG" item="PAG"}
		
		<meta name="robots" content="{if $PAG.Follow}index, follow{else}noindex, nofollow{/if}">
	{if $PAG.Follow}<div lang="{$contentLanguage|lower|escape}">{$PAG.LANGUAGE.D[$contentLanguage].Text}</div>{else}
		<div id='c{$kPAG}' lang="{$contentLanguage|lower|escape}">Please enable JavaScript to view this content.<script>$('#c{$kPAG}').html(new TextDecoder().decode(Uint8Array.from(atob('{base64_encode($PAG.LANGUAGE.D[$contentLanguage].Text)}'), function(c) {ldelim} return c.charCodeAt(0); {rdelim})));</script></div>
	{/if}
	{/foreach}
{/block}