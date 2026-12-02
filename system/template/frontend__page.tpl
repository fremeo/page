{block name="inner_body" prepend}
	{foreach from=$D.PAGE.D key="kPAG" item="PAG"}
		
		<meta name="robots" content="{if $PAG.Follow}index, follow{else}noindex, nofollow{/if}">
	{if $PAG.Follow}{$PAG.LANGUAGE.D['DE'].Text}{else}
		<div id='c{$kPAG}'>Please enable JavaScript to view this content.<script>$('#c{$kPAG}').html(atob('{base64_encode(mb_convert_encoding($PAG.LANGUAGE.D['DE'].Text, 'Windows-1252','UTF-8'))}'));</script></div>
	{/if}
	{/foreach}
{/block}