      </main>

      <!-- Footer -->
      <footer class="px-6 py-4 text-xs text-slate-400 border-t border-slate-200/70 bg-white/60 flex flex-col sm:flex-row items-center justify-between gap-2 no-print">
        <div>&copy; <?= date('Y') ?> <strong class="text-blue-900">Yayasan Wachid Hasyim Surabaya</strong> — SIMPTK.</div>
        <div>PHP Native • MySQL • Tailwind CSS • jQuery</div>
      </footer>
    </div>
  </div>

  <!-- Global Warning / Confirmation Dialog Box -->
  <div id="simptk-confirm-modal" class="fixed inset-0 z-[9996] hidden items-center justify-center p-4">
    <div id="confirm-modal-backdrop" class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px]"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border-t-4 border-yellow-400 z-10">
      <div class="flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-yellow-100 text-yellow-700 flex items-center justify-center shrink-0">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
          </svg>
        </div>
        <div class="flex-1">
          <h3 id="confirm-modal-title" class="text-base font-extrabold text-blue-950">Konfirmasi</h3>
          <div id="confirm-modal-message" class="mt-1.5 text-sm text-slate-600 leading-relaxed"></div>
        </div>
      </div>
      <div class="mt-6 flex items-center justify-end gap-2.5">
        <button id="confirm-modal-cancel" type="button"
                class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
          Batal
        </button>
        <button id="confirm-modal-ok" type="button"
                class="px-4 py-2 rounded-xl text-sm font-bold bg-yellow-400 hover:bg-yellow-500 text-blue-950 transition shadow-sm">
          Ya, Lanjutkan
        </button>
      </div>
    </div>
  </div>

  <!-- Core App Script -->
  <script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
  <?php if (!empty($pageScript)): ?>
    <?= $pageScript ?>
  <?php endif; ?>
</body>
</html>
