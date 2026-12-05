/**
 * SIMPTK Yayasan Wachid Hasyim Surabaya - Core Frontend Engine
 * Ringan, cepat, aman (auto-attach CSRF), custom loader, toast & modal helper.
 */
window.Simptk = (function ($) {
  'use strict';

  const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';
  const baseUrl   = $('meta[name="base-url"]').attr('content') || '';
  let activeRequests = 0;

  // Auto-attach CSRF header pada semua jQuery AJAX request
  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': csrfToken,
      'X-Requested-With': 'XMLHttpRequest'
    }
  });

  // Hide page preloader segera setelah DOM siap (super cepat)
  function hidePreloader() {
    const $pre = $('#simptk-preloader');
    if ($pre.length) {
      setTimeout(() => $pre.addClass('is-hidden'), 160);
    }
  }

  // Custom AJAX loader + top progress bar
  function showLoader(text) {
    activeRequests++;
    const $bar = $('#simptk-top-progress');
    const $ov  = $('#simptk-ajax-overlay');
    if (text) {
      $('#simptk-ajax-text').text(text);
    } else {
      $('#simptk-ajax-text').text('Memproses data...');
    }
    $bar.css({ opacity: 1, width: '72%' });
    $ov.addClass('is-visible');
  }

  function hideLoader() {
    activeRequests = Math.max(0, activeRequests - 1);
    if (activeRequests === 0) {
      const $bar = $('#simptk-top-progress');
      const $ov  = $('#simptk-ajax-overlay');
      $bar.css('width', '100%');
      setTimeout(() => {
        $bar.css({ opacity: 0, width: '0%' });
      }, 220);
      $ov.removeClass('is-visible');
    }
  }

  // Escape HTML sisi client untuk mencegah DOM XSS
  function esc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // Toast notification (Kuning-Biru-Putih)
  function toast(message, type = 'success') {
    const $container = $('#simptk-toast-container');
    if (!$container.length) return;

    const styles = {
      success: 'bg-blue-900 text-white border-l-4 border-yellow-400',
      error:   'bg-red-700 text-white border-l-4 border-yellow-300',
      warning: 'bg-yellow-400 text-blue-950 border-l-4 border-blue-900',
      info:    'bg-white text-blue-950 border border-blue-200 border-l-4 border-l-blue-700'
    };

    const icons = {
      success: '<svg class="w-5 h-5 text-yellow-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>',
      error:   '<svg class="w-5 h-5 text-yellow-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg>',
      warning: '<svg class="w-5 h-5 text-blue-950 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
      info:    '<svg class="w-5 h-5 text-blue-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
    };

    const $el = $(`
      <div class="pointer-events-auto flex items-start gap-3 px-4 py-3 rounded-xl shadow-lg max-w-sm text-sm font-medium transition-all duration-200 opacity-0 translate-y-2 ${styles[type] || styles.info}">
        ${icons[type] || icons.info}
        <div class="flex-1 leading-snug">${esc(message)}</div>
        <button type="button" class="opacity-75 hover:opacity-100 ml-1" aria-label="Tutup">&times;</button>
      </div>
    `);

    $el.find('button').on('click', () => $el.remove());
    $container.append($el);
    requestAnimationFrame(() => $el.removeClass('opacity-0 translate-y-2'));

    setTimeout(() => {
      $el.addClass('opacity-0 translate-y-2');
      setTimeout(() => $el.remove(), 220);
    }, 4000);
  }

  // Dialog Box Warning / Confirm (mendukung warning lock submit maupun hapus)
  let confirmCallback = null;
  function confirmDialog({ title, message, confirmText = 'Ya, Lanjutkan', type = 'warning', onConfirm }) {
    const $modal = $('#simptk-confirm-modal');
    if (!$modal.length) {
      if (window.confirm(message) && typeof onConfirm === 'function') onConfirm();
      return;
    }

    $('#confirm-modal-title').text(title || 'Konfirmasi');
    $('#confirm-modal-message').html(message || '');
    const $btn = $('#confirm-modal-ok');
    $btn.text(confirmText);

    $btn.removeClass('bg-red-600 hover:bg-red-700 bg-blue-800 hover:bg-blue-900 bg-yellow-400 hover:bg-yellow-500 text-white text-blue-950');
    if (type === 'danger') {
      $btn.addClass('bg-red-600 hover:bg-red-700 text-white');
    } else if (type === 'warning') {
      $btn.addClass('bg-yellow-400 hover:bg-yellow-500 text-blue-950');
    } else {
      $btn.addClass('bg-blue-800 hover:bg-blue-900 text-white');
    }

    confirmCallback = onConfirm;
    $modal.removeClass('hidden').addClass('flex');
  }

  // Wrapper AJAX standar untuk JSON maupun FormData
  function api(endpoint, options = {}) {
    const isFormData = options.data instanceof FormData;
    const loaderText = options.loaderText || 'Memproses data...';
    const silent     = options.silent === true;

    if (!silent) showLoader(loaderText);

    return $.ajax({
      url: baseUrl + '/api/' + endpoint.replace(/^\/+/, ''),
      method: options.method || 'GET',
      data: options.data || {},
      processData: isFormData ? false : true,
      contentType: isFormData ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
      dataType: 'json'
    }).always(function () {
      if (!silent) hideLoader();
    }).fail(function (xhr) {
      if (xhr.status === 401) {
        toast('Sesi Anda telah berakhir. Mengarahkan ke halaman login...', 'warning');
        setTimeout(() => { window.location.href = baseUrl + '/login.php'; }, 900);
        return;
      }
      const res = xhr.responseJSON;
      if (!options.suppressErrorToast) {
        toast(res && res.message ? res.message : 'Terjadi kesalahan komunikasi dengan server.', 'error');
      }
    });
  }

  // Inisialisasi UI global
  $(function () {
    hidePreloader();

    // Tampilkan loader singkat saat berpindah halaman via link sidebar/menu
    $(document).on('click', 'a[data-nav="true"]', function (e) {
      if (!e.ctrlKey && !e.metaKey && !e.shiftKey && this.target !== '_blank') {
        $('#simptk-top-progress').css({ opacity: 1, width: '65%' });
      }
    });

    // Toggle sidebar mobile
    $('#btn-sidebar-open').on('click', function () {
      $('#app-sidebar').removeClass('-translate-x-full');
      $('#sidebar-backdrop').removeClass('hidden');
    });
    $('#btn-sidebar-close, #sidebar-backdrop').on('click', function () {
      $('#app-sidebar').addClass('-translate-x-full');
      $('#sidebar-backdrop').addClass('hidden');
    });

    // Confirm modal handlers
    $('#confirm-modal-cancel, #confirm-modal-backdrop').on('click', function () {
      $('#simptk-confirm-modal').addClass('hidden').removeClass('flex');
      confirmCallback = null;
    });
    $('#confirm-modal-ok').on('click', function () {
      $('#simptk-confirm-modal').addClass('hidden').removeClass('flex');
      const cb = confirmCallback;
      confirmCallback = null;
      if (typeof cb === 'function') cb();
    });
  });

  return {
    baseUrl,
    csrfToken,
    showLoader,
    hideLoader,
    esc,
    toast,
    confirmDialog,
    api
  };
})(jQuery);
