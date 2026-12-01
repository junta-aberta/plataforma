{* Hidden field of the 'junta' theme. The CSRF token, the username of a password
   form and the confirmation markers are readOnly elements (their value never
   comes from the request): the `readonly` attribute is not valid on a hidden
   input. *}
<input type="hidden" {$element->attrs()->set('class', null)->set('readonly', null)}>
