  </main>
  <footer class="foot no-print"><?= e(APP_FULL_NAME) ?></footer>
</div>
</div>
<!-- Shared confirmation dialog for destructive actions -->
<div class="modal fade" id="confirmModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title">Please confirm</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body" id="confirmText"></div>
  <div class="modal-footer"><button class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" id="confirmOk">Yes, continue</button></div>
</div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js') . '?v=' . filemtime(dirname(__DIR__) . '/assets/js/app.js')) ?>"></script>
</body>
</html>
