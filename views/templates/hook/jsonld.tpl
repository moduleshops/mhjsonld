{* MH JSON-LD output *}
{if isset($mhjsonld_payload) && $mhjsonld_payload}
<script type="application/ld+json">
{$mhjsonld_payload nofilter}
</script>
{/if}
