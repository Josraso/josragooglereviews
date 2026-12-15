{**
 * Una reseña de Google
 *
 * @author josra
 *}
<article class="jgr-card">
  <div class="jgr-card__head">
    {if $r.photo_uri}
      <img class="jgr-card__avatar" src="{$r.photo_uri|escape:'html':'UTF-8'}" alt="" loading="lazy" referrerpolicy="no-referrer" width="40" height="40">
    {else}
      <span class="jgr-card__avatar jgr-card__avatar--txt" aria-hidden="true">{$r.initial|escape:'html':'UTF-8'}</span>
    {/if}
    <div>
      {if $r.author_uri}
        <a class="jgr-card__author" href="{$r.author_uri|escape:'html':'UTF-8'}" target="_blank" rel="noopener nofollow">{$r.author|escape:'html':'UTF-8'}</a>
      {else}
        <span class="jgr-card__author">{$r.author|escape:'html':'UTF-8'}</span>
      {/if}
      <div class="jgr-card__meta">{$r.stars nofilter}{if $r.date} <span>{$r.date|escape:'html':'UTF-8'}</span>{/if}</div>
    </div>
  </div>
  {if $r.text}
    <div class="jgr-card__text" data-jgr-text>{$r.text|escape:'html':'UTF-8'|nl2br nofilter}</div>
    <button type="button" class="jgr-card__more" data-jgr-more hidden>{l s='Leer más' mod='josragooglereviews'}</button>
  {/if}
</article>
