{* Deadline of a request of the inbox as a tag: "Atrasado 3 dias" (red),
   "Vence hoje" / "Vence amanhã" (yellow), "Faltam 4 dias" (neutral), always
   with text and an icon, never the colour alone. Needs `item` (InboxItem). *}
{$deadline = $item->deadline()}
{$deadline_icons = ['late' => 'alert', 'soon' => 'clock', 'ok' => 'calendar', 'none' => 'calendar', 'closed' => 'check']}
<span class="admin-tag admin-tag-{$deadline.state}">{include file='shared/_icon.tpl' name=$deadline_icons[$deadline.state] size=16}{$deadline.label|escape}</span>
