{* The progress list of a form in steps (App\Core\Http\FormSteps::items()):
   $step_items, and $steps_label for its name. Not navigation: the person
   goes back with «Voltar» or changes a part from the review. *}
<ol class="request-steps mt-24" aria-label="{$steps_label|escape}">
    {foreach $step_items as $item}
    <li class="request-step request-step-{$item.state}"{if $item.state == 'current'} aria-current="step"{/if}>
        <span class="request-step-number" aria-hidden="true">{$item@iteration}</span>
        <span>{$item.title|escape}{if $item.state == 'done'}<span class="sr-only"> (preenchido)</span>{/if}</span>
    </li>
    {/foreach}
</ol>
