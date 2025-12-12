{if $feature_values|count > 0}
    <div class="product-miniature-features">
        <span class="label">{l s="Opcional" d="Shop.Theme.Catalog"}:</span>
        {foreach from=$feature_values item=val}
            <span class="value">{$val|escape:'htmlall':'UTF-8'}</span>
        {/foreach}
    </div>
{/if}
