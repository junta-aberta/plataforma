{* PDF of a document issued by a service (Dompdf, A4): the title and the text
   come from the service (configuration of the tenant), with the request's
   data. Only data URIs for images (remote resources are disabled). *}
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<meta charset="utf-8">
<title>{$document->title|escape} n.º {$document->reference()|escape}</title>
<style>
    @page { margin: 22mm 22mm 28mm 22mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11pt; line-height: 1.55; color: #1a1a1a; }
    .header { text-align: center; }
    .header img { height: 70px; }
    .header .name { margin-top: 6px; font-size: 13pt; font-weight: bold; }
    .header .place { font-size: 9.5pt; color: #4b5563; }
    h1 { margin: 28px 0 22px; text-align: center; font-size: 15pt; letter-spacing: 1px; text-transform: uppercase; }
    p { margin: 0 0 12px; text-align: justify; }
    .date { margin-top: 24px; }
    .signature { margin-top: 26px; text-align: center; }
    .signature .role { margin-bottom: 4px; }
    .signature img { height: 60px; }
    .signature .line { margin: 0 auto; width: 60%; border-top: 1px solid #1a1a1a; padding-top: 4px; }
    .footer { position: fixed; bottom: -16mm; left: 0; right: 0; font-size: 8.5pt; color: #4b5563; }
    .footer table { width: 100%; border-top: 1px solid #d1d5db; }
    .footer td { vertical-align: top; padding-top: 6px; }
    .footer .qr { width: 70px; text-align: right; }
    .footer .qr img { width: 62px; height: 62px; }
</style>
</head>
<body>
<div class="footer">
    <table>
        <tr>
            <td>
                {$document->title|escape} n.º {$document->reference()|escape}, emitido em {$issued_on|escape}.<br>
                Código de verificação: <strong>{$document->formattedCode()|escape}</strong><br>
                Confirme que este documento é verdadeiro em {$verify_page|escape}
            </td>
            <td class="qr"><img src="{$qr_code}" alt=""></td>
        </tr>
    </table>
</div>

<div class="header">
    {if $coat_of_arms}<img src="{$coat_of_arms}" alt=""><br>{/if}
    <div class="name">{$tenant->name|escape}</div>
    <div class="place">Junta de Freguesia</div>
    {if $tenant->concelho}<div class="place">Concelho de {$tenant->concelho|escape}{if $tenant->distrito} · Distrito de {$tenant->distrito|escape}{/if}</div>{/if}
</div>

<h1>{$document->title|escape}</h1>

{foreach $paragraphs as $lines}
<p>{foreach $lines as $line}{$line|escape}{if !$line@last}<br>{/if}{/foreach}</p>
{/foreach}

<p class="date">{$tenant->name|escape}, {$issued_on|escape}.</p>

<div class="signature">
    <div class="role">{$signatory_role|escape}</div>
    {if $signature}<img src="{$signature}" alt=""><br>{else}<br><br><br>{/if}
    <div class="line">{if $signatory_name}{$signatory_name|escape}{else}&nbsp;{/if}</div>
</div>
</body>
</html>
