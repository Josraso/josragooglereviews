{**
 * Insignia flotante con la puntuación de la ficha de Google y panel con las reseñas
 *
 * @author josra
 *}
<div id="jgr-badge" class="jgr-badge jgr-badge--{$jgr.side|escape:'html':'UTF-8'}{if !$jgr.mobile} jgr-badge--nomobile{/if}" style="--jgr-color:{$jgr.color|escape:'html':'UTF-8'};--jgr-side:{$jgr.side_px|escape:'html':'UTF-8'}px;--jgr-bottom:{$jgr.bottom_px|escape:'html':'UTF-8'}px;--jgr-mside:{$jgr.mside_px|escape:'html':'UTF-8'}px;--jgr-mbottom:{$jgr.mbottom_px|escape:'html':'UTF-8'}px">
  {if $jgr.click == 'panel'}
    <button type="button" class="jgr-badge__main" data-jgr-open="jgr-modal" aria-haspopup="dialog">
  {else}
    <a class="jgr-badge__main" href="{$jgr.all_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">
  {/if}
      <span class="jgr-g" aria-hidden="true"><span>G</span></span>
      <span class="jgr-badge__body">
        <span class="jgr-badge__title">{l s='Reseñas de Google' mod='josragooglereviews'}</span>
        <span class="jgr-badge__score"><b>{$jgr.rating_txt|escape:'html':'UTF-8'}</b> {$jgr.stars nofilter}</span>
        <span class="jgr-badge__count">{$jgr.count_txt|escape:'html':'UTF-8'}</span>
      </span>
  {if $jgr.click == 'panel'}
    </button>
  {else}
    </a>
  {/if}
  {if $jgr.closable}
    <button type="button" class="jgr-badge__close" data-jgr-close-badge aria-label="{l s='Ocultar' mod='josragooglereviews'}">&times;</button>
  {/if}
</div>
{if $jgr.click == 'panel'}
<div id="jgr-modal" class="jgr-modal" hidden role="dialog" aria-modal="true" aria-label="{l s='Reseñas de Google' mod='josragooglereviews'}">
  <div class="jgr-modal__backdrop" data-jgr-close></div>
  <div class="jgr-modal__box" style="--jgr-color:{$jgr.color|escape:'html':'UTF-8'}">
    <button type="button" class="jgr-modal__x" data-jgr-close aria-label="{l s='Cerrar' mod='josragooglereviews'}">&times;</button>
    <div class="jgr-head">
      <div class="jgr-head__left">
        <div class="jgr-google" aria-label="Google"><span>G</span><span>o</span><span>o</span><span>g</span><span>l</span><span>e</span></div>
        {if $jgr.name}<div class="jgr-head__name">{$jgr.name|escape:'html':'UTF-8'}</div>{/if}
        <div class="jgr-head__score"><b>{$jgr.rating_txt|escape:'html':'UTF-8'}</b> {$jgr.stars nofilter} <span>{$jgr.count_txt|escape:'html':'UTF-8'}</span></div>
      </div>
      <a class="btn btn-primary jgr-btn" href="{$jgr.write_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Escribir una reseña' mod='josragooglereviews'}</a>
    </div>
    <div class="jgr-modal__list">
      {foreach from=$jgr.reviews item=r}
        {include file=$jgr.card_tpl r=$r}
      {/foreach}
    </div>
    <div class="jgr-modal__foot">
      <a class="btn btn-secondary btn-default jgr-btn" href="{$jgr.all_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Ver todas las reseñas en Google' mod='josragooglereviews'}</a>
    </div>
  </div>
</div>
{/if}
