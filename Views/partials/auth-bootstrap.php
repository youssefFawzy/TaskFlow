<script>
  window.TASKFLOW_AUTH = <?= json_encode(
      $authUser ?? null,
      JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
  ) ?>;
  window.TASKFLOW_CSRF_TOKEN = <?= json_encode(
      $csrfToken ?? '',
      JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
  ) ?>;
</script>
