# Guesant Design System

**Flat content, tactile surfaces.** O canvas liso mantém o foco na leitura.
Aqua, Snow Leopard, Lion, Oxygen e os MacBooks Unibody orientam a escolha
de materiais, o relevo funcional e a iluminação de cima para baixo.
A escala Aluminum usa os cinzas do Bootstrap como base. Graphite define
o modo escuro. Aqua Blue identifica links, foco, ações primárias e seleção.
O verde permanece disponível nos estados semânticos de sucesso.

## Avaliação

Abra [o guia local](http://localhost:8080/design-guide) ou sua
[versão em inglês](http://localhost:8080/en/design-guide).
Alterne Sistema, Claro e Escuro no cabeçalho. Compare as amostras
com e sem grão e percorra os controles com o teclado.
Os exemplos editorial e administrativo usam dados de demonstração.

## Tokens e materiais

| Camada      | Convenção                 | Exemplos                                                                                            |
| ----------- | ------------------------- | --------------------------------------------------------------------------------------------------- |
| Primitivos  | Escalas de valores        | `--neutral-300`, `--graphite-300`, `--aqua-700`, `--radius-md`, `--font-ui`                         |
| Semânticos  | Função no tema            | `--color-background`, `--color-text`, `--color-link`, `--color-border`, `--color-focus`             |
| Materiais   | Acabamento e profundidade | `--material-noise-opacity`, `--material-gradient-strength`, `--material-highlight`, `--elevation-1` |
| Componentes | Superfície específica     | `--header-background`, `--card-background`, `--sidebar-background`                                  |

| Classe              | Material                     | Uso                                      |
| ------------------- | ---------------------------- | ---------------------------------------- |
| `surface-canvas`    | Liso, nível 0                | Conteúdo editorial e áreas de trabalho   |
| `surface-chrome`    | Grão e luz superior, nível 1 | Cabeçalho global e rodapé                |
| `surface-secondary` | Grão atenuado, luz interna   | Cabeçalho contextual, masthead e sidebar |
| `surface-raised`    | Grão, borda e nível 1        | Painel de conteúdo                       |
| `surface-inset`     | Profundidade invertida       | Campos e blocos de código                |
| `surface-control`   | Gradiente e nível 2          | Controle elevado                         |
| `surface-selected`  | Azul, peso e linha interna   | Seleção com indicação visual adicional   |

Menus e overlays usam nível 3. Diálogos usam nível 4. Campos e controles
pressionados usam `--elevation-inset`. A sombra exterior cresce conforme a
superfície se afasta do canvas. A luz interna permanece na borda superior.
Os raios de 2, 4, 6, 8 e 12 px e a borda padrão de 1 px ficam em
`tokens.css`. O ritmo de espaçamento usa a escala de utilitários do
Bootstrap. Geist continua na interface e Roboto Slab nos títulos editoriais.

## Microtextura

O PNG monocromático determinístico foi avaliado como opção de rasterização
previsível em 2×. A implementação usa um SVG local que pesa menos de 1 KB
e pode ser rasterizado na densidade da tela. O SVG usa `fractalNoise`
com frequência 0,8, uma oitava, semente fixa e costura. A matriz copia
o canal de ruído para RGB e torna o resultado opaco e monocromático.
A composição usa `soft-light` entre dois gradientes equivalentes.
O gradiente superior mascara a maior parte do grão. A intensidade padrão
é de 18% no Aluminum e 17% no Graphite. A composição se aplica ao fundo,
sem afetar texto ou ícones. Os preenchimentos CSS oferecem cor de
reserva quando a imagem está indisponível.

Para ajustar a textura globalmente, altere `--material-noise-opacity`,
`--material-noise-scale` ou `--material-noise-blend` em `tokens.css`.
A frequência e semente ficam em `micrograin.svg`. Use o guia para
comparar intensidade, escala, gradiente, luz, sombra e cor. Os ajustes
do laboratório ficam em `guide.css`.

## Integração e manutenção

O `DesignAsset` usa o diretório público do Yii3 e declara
`BootstrapAsset` como dependência. O AssetManager registra Bootstrap
5.3.9, `tokens.css`, `materials.css` e `webpage.css` nessa ordem.
O SVG local é servido com cache HTTP pelo servidor.
O guia registra seu CSS somente na própria view. O tema usa CSS nativo,
sem compilação Sass ou dependências de execução adicionais.
As variáveis semânticas alimentam as variáveis globais e locais do
Bootstrap. Ao mudar uma cor utilizada em utilitários RGB, atualize
também os canais correspondentes no bloco de compatibilidade.

O layout compartilhado carrega `theme.js` no head antes dos estilos.
O script preserva a chave de armazenamento e a preferência Sistema.
O mesmo `data-bs-theme` alimenta o Bootstrap e os materiais. O
cabeçalho global mantém navegação, idioma e aparência. O contextual
continua responsável pelo título ou masthead. O painel conserva
cabeçalho e sidebar próprios e lê a preferência escolhida no portal.

Para um painel interativo, comece com o componente Bootstrap adequado
e aplique apenas as classes necessárias. Um painel informativo pode
usar o mesmo material sem receber uma ação.

```html
<section class="surface-raised p-3">
    <h2 class="h5">Exportação</h2>
    <button class="btn btn-primary" type="button">Exportar</button>
</section>
```

Em navegação ativa, mantenha `aria-current`. Em controles selecionáveis,
mantenha elementos nativos e os estados ARIA aplicáveis. Use o contorno
de foco com contraste nos dois temas, uma indicação adicional de
seleção e mensagens para estados de validação. O modo de cores forçadas
remove os fundos decorativos e reforça a seleção com sublinhado.
As transições continuam sob as regras de movimento reduzido do Bootstrap.
Revise componentes novos com teclado, zoom e ambos os temas.
