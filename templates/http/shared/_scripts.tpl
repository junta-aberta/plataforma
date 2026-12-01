{* Scripts of the Nata form builder, all served by the installation (no CDN).

   public/nata/ is copied from the core by `composer install` (post-install-cmd:
   sync-nata-assets.php). public/i18n/pt.js holds the pt-PT translations of
   nata.js, generated from resources/locales/por/default.po with
   `php bin/nata.php generate_i18n_js --locale pt --force`; nata.js looks them up
   by <html lang>, "pt-PT", while the PHP locale (and the file) is "pt". *}
<script src="/i18n/pt.js?v={$asset_versions.i18n}"></script>
<script>
    if (typeof i18n !== 'undefined' && i18n.pt) { i18n['pt-PT'] = i18n.pt; }
</script>
<script src="/nata/nata.min.js?v={$asset_versions.nata}"></script>
<script src="/nata/nata.form.min.js?v={$asset_versions.nata_form}"></script>
<script src="/js/junta-aberta.js?v={$asset_versions.app_js}"></script>
