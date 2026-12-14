# Avisos de terceiros

O Junta Aberta é distribuído sob a EUPL-1.2 (ver LICENSE). Inclui ou deriva dos seguintes trabalhos de terceiros, cada um sob a sua licença.

## Ágora Design System

- Origem: pacote npm `@ama-pt/agora-design-system`, versão 4.0.4 (publicado a 2026-11-06).
- Usado em: `tokens/agora.css` (valores dos tokens: neutros, cores de estado, foco, tipografia, espaçamento, breakpoints, raios, sombras, z-index), nos estilos de formulário, foco e ligações de `resources/css/app.css` e nos ícones: os desenhos (os caminhos SVG) dos ícones `line-*` em `templates/http/shared/_icon.tpl` e na seta dos submenus de `public/js/junta-aberta.js`, e dos ícones `solid-facebook`, `solid-instagram`, `solid-youtube` e `solid-whatsapp` em `templates/http/shared/_social_icon.tpl`, copiados dos módulos de ícones do pacote.
- Licença: MIT, declarada no `package.json` do pacote (`"license": "MIT"`, `"author": "AMA"`).
- Nota: o pacote não inclui o ficheiro LICENSE nem um aviso de copyright, e o repositório indicado (`gitlab.devops.ama.lan`) não é público. O texto abaixo é o texto MIT padrão, atribuído à AMA, autora declarada do pacote.
- Não foram copiados: as paletas primária e secundária do gov.pt, logótipos nem componentes React (dos ícones, só os desenhos).

```
MIT License

Copyright (c) AMA (Agência para a Modernização Administrativa)

Permission is hereby granted, free of charge, to any person obtaining a copy of this software and
associated documentation files (the "Software"), to deal in the Software without restriction, including
without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the
following conditions:

The above copyright notice and this permission notice shall be included in all copies or substantial
portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT
LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO
EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER
IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE
USE OR OTHER DEALINGS IN THE SOFTWARE.
```

## Noto Sans

- Origem: pacote npm `@fontsource/noto-sans`, versão 5.3.0.
- Usado em: `public/fonts/noto-sans/` (pesos 300, 400, 500, 600 e 700, estilo normal, subsets latin e latin-ext, woff2). A cópia da licença está também em `public/fonts/noto-sans/OFL.txt`.
- Licença: SIL Open Font License, versão 1.1.

```
Copyright 2022 The Noto Project Authors (https://github.com/notofonts/latin-greek-cyrillic) NotoSans-Italic[wdth,wght].ttf: Copyright 2022 The Noto Project Authors (https://github.com/notofonts/latin-greek-cyrillic)

This Font Software is licensed under the SIL Open Font License, Version 1.1.
This license is copied below, and is also available with a FAQ at:
http://scripts.sil.org/OFL


-----------------------------------------------------------
SIL OPEN FONT LICENSE Version 1.1 - 26 February 2007
-----------------------------------------------------------

PREAMBLE
The goals of the Open Font License (OFL) are to stimulate worldwide
development of collaborative font projects, to support the font creation
efforts of academic and linguistic communities, and to provide a free and
open framework in which fonts may be shared and improved in partnership
with others.

The OFL allows the licensed fonts to be used, studied, modified and
redistributed freely as long as they are not sold by themselves. The
fonts, including any derivative works, can be bundled, embedded,
redistributed and/or sold with any software provided that any reserved
names are not used by derivative works. The fonts and derivatives,
however, cannot be released under any other type of license. The
requirement for fonts to remain under this license does not apply
to any document created using the fonts or their derivatives.

DEFINITIONS
"Font Software" refers to the set of files released by the Copyright
Holder(s) under this license and clearly marked as such. This may
include source files, build scripts and documentation.

"Reserved Font Name" refers to any names specified as such after the
copyright statement(s).

"Original Version" refers to the collection of Font Software components as
distributed by the Copyright Holder(s).

"Modified Version" refers to any derivative made by adding to, deleting,
or substituting -- in part or in whole -- any of the components of the
Original Version, by changing formats or by porting the Font Software to a
new environment.

"Author" refers to any designer, engineer, programmer, technical
writer or other person who contributed to the Font Software.

PERMISSION & CONDITIONS
Permission is hereby granted, free of charge, to any person obtaining
a copy of the Font Software, to use, study, copy, merge, embed, modify,
redistribute, and sell modified and unmodified copies of the Font
Software, subject to the following conditions:

1) Neither the Font Software nor any of its individual components,
in Original or Modified Versions, may be sold by itself.

2) Original or Modified Versions of the Font Software may be bundled,
redistributed and/or sold with any software, provided that each copy
contains the above copyright notice and this license. These can be
included either as stand-alone text files, human-readable headers or
in the appropriate machine-readable metadata fields within text or
binary files as long as those fields can be easily viewed by the user.

3) No Modified Version of the Font Software may use the Reserved Font
Name(s) unless explicit written permission is granted by the corresponding
Copyright Holder. This restriction only applies to the primary font name as
presented to the users.

4) The name(s) of the Copyright Holder(s) or the Author(s) of the Font
Software shall not be used to promote, endorse or advertise any
Modified Version, except to acknowledge the contribution(s) of the
Copyright Holder(s) and the Author(s) or with their explicit written
permission.

5) The Font Software, modified or unmodified, in part or in whole,
must be distributed entirely under this license, and must not be
distributed under any other license. The requirement for fonts to
remain under this license does not apply to any document created
using the Font Software.

TERMINATION
This license becomes null and void if any of the above conditions are
not met.

DISCLAIMER
THE FONT SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND,
EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO ANY WARRANTIES OF
MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT
OF COPYRIGHT, PATENT, TRADEMARK, OR OTHER RIGHT. IN NO EVENT SHALL THE
COPYRIGHT HOLDER BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY,
INCLUDING ANY GENERAL, SPECIAL, INDIRECT, INCIDENTAL, OR CONSEQUENTIAL
DAMAGES, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING
FROM, OUT OF THE USE OR INABILITY TO USE THE FONT SOFTWARE OR FROM
OTHER DEALINGS IN THE FONT SOFTWARE.
```

## htmx

- Origem: pacote npm `htmx.org`, versão 2.0.8.
- Usado em: `public/js/htmx.min.js`.
- Licença: Zero-Clause BSD.

```
Zero-Clause BSD
=============

Permission to use, copy, modify, and/or distribute this software for
any purpose with or without fee is hereby granted.

THE SOFTWARE IS PROVIDED “AS IS” AND THE AUTHOR DISCLAIMS ALL
WARRANTIES WITH REGARD TO THIS SOFTWARE INCLUDING ALL IMPLIED WARRANTIES
OF MERCHANTABILITY AND FITNESS. IN NO EVENT SHALL THE AUTHOR BE LIABLE
FOR ANY SPECIAL, DIRECT, INDIRECT, OR CONSEQUENTIAL DAMAGES OR ANY
DAMAGES WHATSOEVER RESULTING FROM LOSS OF USE, DATA OR PROFITS, WHETHER IN
AN ACTION OF CONTRACT, NEGLIGENCE OR OTHER TORTIOUS ACTION, ARISING OUT
OF OR IN CONNECTION WITH THE USE OR PERFORMANCE OF THIS SOFTWARE.
```

## Mapa das ocorrências (MapLibre, PMTiles, Protomaps, OpenStreetMap)

Os ficheiros de `public/map/` são gerados por `npm run build:map` (`resources/map/build-map.mjs`):

- **MapLibre GL JS** (pacote npm `maplibre-gl`, versão 6.22.0): `public/map/maplibre-gl.mjs`, `maplibre-gl-worker.mjs` e `maplibre-gl.css`. Licença BSD-3-Clause (indicada no início de `maplibre-gl.mjs`; o texto está no `LICENSE.txt` do pacote).
- **PMTiles** (pacote npm `pmtiles`, versão 4.5.0, Protomaps): `public/map/pmtiles.js`. Licença BSD-3-Clause.
- **Estilo do mapa** (pacote npm `@protomaps/basemaps`, versão 5.7.2, sabor `light`): `public/map/style.json`, gerado a partir dele. Licença BSD-3-Clause.
- **Fontes do mapa** (Noto Sans Regular, Medium e Italic em glifos PBF, do repositório `protomaps/basemaps-assets`, commit `028c18f`): `public/map/fonts/`. Licença SIL Open Font License 1.1 (cópia em `public/map/fonts/OFL.txt`).
- **Ícones do mapa** (sprites `light` do mesmo repositório): `public/map/sprites/`. Derivados dos ícones `tangrams/icons`, licença MIT.
- **Dados do mapa:** os mosaicos de cada freguesia (`public/tenants/<id>/map/*.pmtiles`, fora do git) e as ruas da tabela `street_lines` vêm do OpenStreetMap, pelas builds do Protomaps, e o limite da freguesia vem da API do OpenStreetMap. © Contribuidores do OpenStreetMap, sob a Open Database License (ODbL) 1.0; o mapa mostra sempre a atribuição «© OpenStreetMap», com a ligação para https://www.openstreetmap.org/copyright.

## Simple Icons

- Origem: pacote npm `simple-icons`, versão 16.40.0 (https://simpleicons.org).
- Usado em: `templates/http/shared/_social_icon.tpl` (o desenho do logótipo do TikTok, que o Ágora não tem, nas ligações às redes sociais de cada freguesia).
- Licença: CC0 1.0 Universal (domínio público), declarada no `package.json` do pacote (`"license": "CC0-1.0"`).
- Nota: os logótipos são marcas dos seus titulares. São usados só para indicar a ligação à página da freguesia nessa rede, nunca como marca do Junta Aberta nem para sugerir uma parceria.
