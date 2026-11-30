# Regras do Repositório — UFF Medicina 2027

## Sincronização obrigatória da pasta `site-php/`
A pasta `site-php/` contém **exatamente** o pacote enxuto pronto para envio ao servidor PHP de produção (`index.php`, `.htaccess`, `manifest.webmanifest`, `OneSignalSDKWorker.js`, `css/bundle.min.css`, `js/bundle.min.js`, `js/site-config.js` e apenas os assets referenciados em produção).

**Sempre** que qualquer arquivo do site for alterado (`index.html`, `css/*`, `js/*`, `assets/*`, `manifest.webmanifest` ou `OneSignalSDKWorker.js`):
1. Se alterou CSS em `css/*.css`, reconstrua `css/bundle.min.css`.
2. Execute:
   ```bash
   python3 scripts/sync_site_php.py
   ```
   (ou `npm run sync:php`). Isso recompila `js/bundle.min.js` e replica automaticamente todas as alterações para `site-php/` sem deixar arquivos órfãos.
3. Inclua as alterações de `site-php/` no mesmo commit.
