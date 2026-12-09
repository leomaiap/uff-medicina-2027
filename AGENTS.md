# Regras do Repositório — UFF Medicina 2027

## Sincronização obrigatória da pasta `site-php/`
A pasta `site-php/` contém **exatamente** o pacote enxuto pronto para envio ao servidor PHP de produção (`index.php`, `.htaccess`, `manifest.webmanifest`, `css/bundle.min.css`, `js/bundle.min.js`, `js/site-config.js` e apenas os assets referenciados em produção).

**Sempre** que qualquer arquivo do site for alterado (`index.html`, `css/*`, `js/*`, `assets/*` ou `manifest.webmanifest`):
1. Se alterou CSS em `css/*.css`, reconstrua `css/bundle.min.css`.
2. Execute:
   ```bash
   python3 scripts/sync_site_php.py
   ```
   (ou `npm run sync:php`). Isso recompila `js/bundle.min.js` e replica automaticamente todas as alterações para `site-php/` sem deixar arquivos órfãos.
3. Inclua as alterações de `site-php/` no mesmo commit.

## Regra visual obrigatória (UI / Design)
- **Proibido** usar pílulas/badges decorativos de status (etiquetas arredondadas em volta de textos não clicáveis) e **proibido** usar pontinhos piscando ou brilhando (`animate-pulse`, bolinhas de status luminosas, etc.) em qualquer parte do site. Prefira sempre tipografia limpa e direta.

## Regra da data de "Última atualização" no rodapé
- Atualize o horário de `Última atualização` no rodapé de `index.html` **somente** quando houver alteração de conteúdo/informação do edital ou texto visível para o candidato (ex.: datas, vagas, regras, FAQ, ementas).
- **Não** altere essa data/hora em mudanças técnicas, visuais, de performance, métricas/API ou infraestrutura.


