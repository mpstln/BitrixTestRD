  <?php global $arContacts; ?>
  <footer class="footer section-container">
    <p class="footer__text">© <?= htmlspecialcharsbx($arContacts['YEAR'] ?? date('Y')) ?> Elfen Lied</p>
  </footer>

  <div class="loader-wrapper">
    <span class="loader"></span>
  </div>

  <script src="<?= SITE_TEMPLATE_PATH ?>/assets/js/slider.js"></script>
  <script type="module" src="<?= SITE_TEMPLATE_PATH ?>/assets/js/main.js"></script>
  <script src="<?= SITE_TEMPLATE_PATH ?>/assets/js/dev.js"></script>
</body>

</html>