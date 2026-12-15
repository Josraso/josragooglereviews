{**
 * Bloque de reseñas de Google para colocar en cualquier hook o con {hook h='displayJosraGoogleReviews'}
 *
 * @author josra
 *}
<section class="jgr-block" style="--jgr-color:{$jgr.color|escape:'html':'UTF-8'}">
  {if $jgr.title}<h2 class="jgr-block__title">{$jgr.title|escape:'html':'UTF-8'}</h2>{/if}
  <div class="jgr-head">
    <div class="jgr-head__left">
      <div class="jgr-google" aria-label="Google"><span>G</span><span>o</span><span>o</span><span>g</span><span>l</span><span>e</span></div>
      <div class="jgr-head__score"><b>{$jgr.rating_txt|escape:'html':'UTF-8'}</b> {$jgr.stars nofilter} <span>{$jgr.count_txt|escape:'html':'UTF-8'}</span></div>
    </div>
    <div class="jgr-head__btns">
      <a class="btn btn-primary jgr-btn" href="{$jgr.write_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Escribir una reseña' mod='josragooglereviews'}</a>
      <a class="btn btn-secondary btn-default jgr-btn" href="{$jgr.all_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Ver todas' mod='josragooglereviews'}</a>
    </div>
  </div>
  {if $jgr.reviews}
    <div class="jgr-slider">
      <button type="button" class="jgr-slider__nav jgr-slider__nav--prev" data-jgr-prev aria-label="{l s='Anteriores' mod='josragooglereviews'}">&lsaquo;</button>
      <div class="jgr-slider__track" data-jgr-track>
        {foreach from=$jgr.reviews item=r}
          {include file=$jgr.card_tpl r=$r}
        {/foreach}
      </div>
      <button type="button" class="jgr-slider__nav jgr-slider__nav--next" data-jgr-next aria-label="{l s='Siguientes' mod='josragooglereviews'}">&rsaquo;</button>
    </div>
  {/if}
</section>
