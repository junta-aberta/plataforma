{* Suggestions of the freguesia's streets for an address input (attribute
   list="freguesia-streets", App\Core\Streets\StreetList). Only suggestions:
   any address can be typed. *}
{if isset($street_suggestions) && $street_suggestions}
<datalist id="freguesia-streets">
    {foreach $street_suggestions as $suggestion}
    <option value="{$suggestion|escape}"></option>
    {/foreach}
</datalist>
{/if}
