jQuery(function ($) {
	$('.pgw-wrap[data-pgw="1"]').each(function () {
		var $wrap    = $(this);
		var $items   = $wrap.find('.pgw-items');
		var $sent    = $wrap.find('.pgw-sentinel');
		var $loader  = $wrap.find('.pgw-loader');

		var token    = $wrap.data('token');
		var nonce    = $wrap.data('nonce');
		var perPage  = parseInt($wrap.data('per-page'), 10) || 12;
		var offset   = parseInt($wrap.data('offset'), 10) || 0;
		var thumbSz  = ($wrap.data('thumb-size') || 'large').toString();

		var busy     = false;
		var ended    = $sent.length === 0;

		// Magnific Popup (gallery mode with next/prev arrows + keyboard)
		$wrap.magnificPopup({
			delegate: 'a.pgw-item',
			type: 'image',
			gallery: {
				enabled: true,
				navigateByImgClick: true,
				tPrev: 'Previous (Left arrow)',
				tNext: 'Next (Right arrow)',
			},
			image: {
				titleSrc: function (item) {
					return item.el.attr('data-title') || '';
				}
			},
			zoom: {
				enabled: true,
				duration: 300
			},
			mainClass: 'mfp-fade'
		});

		function maybeLoad() {
			if (busy || ended) return;
			var winBottom   = $(window).scrollTop() + $(window).height();
			var sentinelTop = $sent.offset().top;

			if (winBottom + 200 >= sentinelTop) {
				busy = true;
				if ($loader.length) $loader.show();

				$.post(pgwInfinite.ajax_url, {
					action:   'pgw_load_more',
					nonce:    nonce,
					token:    token,
					offset:   offset,
					per_page: perPage,
					thumb_size: thumbSz
				}).done(function (resp) {
					if (resp && resp.success) {
						if (resp.data.html) {
							$items.append(resp.data.html);
							// thanks to delegate, new <a> are auto-bound
						}
						offset = resp.data.next_offset || offset;
						if (!resp.data.has_more) {
							ended = true;
							$sent.remove();
						}
					} else {
						ended = true;
						if ($sent.length) $sent.remove();
					}
				}).always(function () {
					busy = false;
					if ($loader.length) $loader.hide();
				});
			}
		}

		$(window).on('scroll.pgw resize.pgw', maybeLoad);
		maybeLoad(); // in case the page is short
	});
});
