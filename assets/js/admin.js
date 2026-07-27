/**
 * Fraud Checker BD — Admin AJAX
 */
(function ($) {
	'use strict';

	var i18n = (window.fraudCheckerBd && fraudCheckerBd.i18n) || {};

	function setStatus($el, message, type) {
		$el
			.removeClass('is-error is-loading')
			.addClass(type ? 'is-' + type : '')
			.text(message || '');
	}

	function escapeHtml(value) {
		return $('<div/>').text(value == null ? '' : String(value)).html();
	}

	function formatRatio(value) {
		var n = parseFloat(value);
		if (isNaN(n)) {
			n = 0;
		}
		return n.toFixed(2) + '%';
	}

	function formatRatioShort(value) {
		var n = parseFloat(value);
		if (isNaN(n)) {
			n = 0;
		}
		if (Math.abs(n - Math.round(n)) < 0.005) {
			return Math.round(n) + '%';
		}
		return n.toFixed(2) + '%';
	}

	function courierLabel(key) {
		var map = {
			steadfast: 'Steadfast',
			pathao: 'Pathao',
			redx: 'RedX',
			paperfly: 'Paperfly',
			carrybee: 'Carrybee'
		};
		return map[key] || key;
	}

	function renderCourierRow(key, data) {
		if (!data) {
			return '';
		}

		if (data.skipped || data.error) {
			return (
				'<div class="fcbd-courier-row">' +
					'<span class="fcbd-courier-name">' + courierLabel(key) + '</span>' +
					'<span class="fcbd-courier-error">' +
						escapeHtml(data.message || data.error || i18n.noData) +
					'</span>' +
				'</div>'
			);
		}

		return (
			'<div class="fcbd-courier-row">' +
				'<span class="fcbd-courier-name">' + courierLabel(key) + '</span>' +
				'<span class="fcbd-courier-meta">' +
					(data.success || 0) + ' / ' + (data.cancel || 0) + ' / ' + (data.total || 0) +
					'<br/>' + formatRatio(data.success_ratio) +
				'</span>' +
			'</div>'
		);
	}

	function renderResults($container, payload) {
		var agg = payload.aggregate || {};
		var successRatio = parseFloat(agg.success_ratio) || 0;
		var html = '';

		html += '<div class="fcbd-aggregate">';
		html += '<div class="fcbd-stat"><span class="fcbd-stat-label">' + (i18n.totalOrders || 'Total Orders') + '</span><span class="fcbd-stat-value">' + (agg.total_deliveries || 0) + '</span></div>';
		html += '<div class="fcbd-stat success"><span class="fcbd-stat-label">' + (i18n.delivered || 'Delivered') + '</span><span class="fcbd-stat-value">' + (agg.total_success || 0) + '</span></div>';
		html += '<div class="fcbd-stat cancel"><span class="fcbd-stat-label">' + (i18n.cancelled || 'Cancelled') + '</span><span class="fcbd-stat-value">' + (agg.total_cancel || 0) + '</span></div>';
		html += '<div class="fcbd-stat"><span class="fcbd-stat-label">' + (i18n.successRate || 'Success Rate') + '</span><span class="fcbd-stat-value">' + formatRatio(agg.success_ratio) + '</span></div>';
		html += '<div class="fcbd-stat cancel"><span class="fcbd-stat-label">' + (i18n.cancelRate || 'Cancellation Rate') + '</span><span class="fcbd-stat-value">' + formatRatio(agg.cancel_ratio) + '</span></div>';
		html += '</div>';

		html += '<div class="fcbd-ratio-bar"><span style="width:' + Math.min(100, Math.max(0, successRatio)) + '%"></span></div>';

		html += '<div class="fcbd-courier-breakdown">';
		html += '<h4>' + (i18n.courierBreak || 'Courier Breakdown') + '</h4>';
		['steadfast', 'pathao', 'redx', 'paperfly', 'carrybee'].forEach(function (key) {
			html += renderCourierRow(key, payload[key]);
		});
		html += '</div>';

		if (payload.from_cache) {
			html += '<span class="fcbd-cache-badge">Cached</span>';
		}

		$container.html(html).show();
	}

	function renderModalTableRow(key, data) {
		var name = escapeHtml(courierLabel(key));

		if (!data || data.skipped || data.error) {
			var msg = (data && (data.message || data.error)) || (i18n.notConfigured || 'Courier not configured.');
			if (data && data.skipped) {
				msg = i18n.notConfigured || 'Courier not configured.';
			}
			return (
				'<tr>' +
					'<td>' + name + '</td>' +
					'<td colspan="4" class="fcbd-courier-muted">' + escapeHtml(msg) + '</td>' +
				'</tr>'
			);
		}

		return (
			'<tr>' +
				'<td>' + name + '</td>' +
				'<td>' + (data.success || 0) + '</td>' +
				'<td>' + (data.cancel || 0) + '</td>' +
				'<td>' + (data.total || 0) + '</td>' +
				'<td><strong>' + formatRatioShort(data.success_ratio) + '</strong></td>' +
			'</tr>'
		);
	}

	function renderModalResults($container, payload) {
		var agg = payload.aggregate || {};
		var html = '';

		html += '<div class="fcbd-popup-cards">';
		html += '<div class="fcbd-popup-card"><span class="fcbd-popup-card__label">' + (i18n.successRatio || 'Success Ratio') + '</span><span class="fcbd-popup-card__value is-success">' + formatRatio(agg.success_ratio) + '</span></div>';
		html += '<div class="fcbd-popup-card"><span class="fcbd-popup-card__label">' + (i18n.cancelRatio || 'Cancel Ratio') + '</span><span class="fcbd-popup-card__value is-cancel">' + formatRatio(agg.cancel_ratio) + '</span></div>';
		html += '<div class="fcbd-popup-card"><span class="fcbd-popup-card__label">' + (i18n.delivered || 'Delivered') + '</span><span class="fcbd-popup-card__value">' + (agg.total_success || 0) + '</span></div>';
		html += '<div class="fcbd-popup-card"><span class="fcbd-popup-card__label">' + (i18n.canceled || 'Canceled') + '</span><span class="fcbd-popup-card__value">' + (agg.total_cancel || 0) + '</span></div>';
		html += '</div>';

		html += '<div class="fcbd-popup-table-wrap"><table class="fcbd-popup-table">';
		html += '<thead><tr>';
		html += '<th>' + (i18n.courier || 'Courier') + '</th>';
		html += '<th>' + (i18n.success || 'Success') + '</th>';
		html += '<th>' + (i18n.cancel || 'Cancel') + '</th>';
		html += '<th>' + (i18n.total || 'Total') + '</th>';
		html += '<th>' + (i18n.successRatio || 'Success Ratio') + '</th>';
		html += '</tr></thead><tbody>';

		['steadfast', 'pathao', 'redx', 'paperfly', 'carrybee'].forEach(function (key) {
			html += renderModalTableRow(key, payload[key]);
		});

		html += '</tbody></table></div>';

		$container.html(html).show();
	}

	function ratioLevel(ratio) {
		if (ratio >= 70) {
			return 'good';
		}
		if (ratio >= 40) {
			return 'warn';
		}
		return 'bad';
	}

	function updateListBadge($wrap, payload) {
		var ratio = parseFloat((payload.aggregate && payload.aggregate.success_ratio) || 0);
		var level = ratioLevel(ratio);
		var label = ratio.toFixed(1) + '%';
		var $badge = $wrap.find('.fcbd-ratio-badge');

		if ($badge.length) {
			$badge
				.removeClass('fcbd-ratio-good fcbd-ratio-warn fcbd-ratio-bad')
				.addClass('fcbd-ratio-' + level)
				.text(label);
		} else {
			$wrap.prepend(
				'<span class="fcbd-ratio-badge fcbd-ratio-' + level + '">' + label + '</span>'
			);
		}
	}

	function requestCheck($box, action) {
		var $phone = $box.find('.fcbd-phone-input');
		var $status = $box.find('.fcbd-status');
		var $results = $box.find('.fcbd-results');
		var $checkBtn = $box.find('.fcbd-check-btn');
		var $refreshBtn = $box.find('.fcbd-refresh-btn');
		var phone = $.trim($phone.val());

		if (!/^01[3-9][0-9]{8}$/.test(phone) && !/^(\+?88)?01[3-9][0-9]{8}$/.test(phone.replace(/[\s\-]/g, ''))) {
			setStatus($status, i18n.invalidPhone || 'Invalid phone', 'error');
			return;
		}

		$checkBtn.prop('disabled', true);
		$refreshBtn.prop('disabled', true);
		setStatus($status, i18n.checking || 'Checking…', 'loading');

		$.ajax({
			url: fraudCheckerBd.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: action,
				nonce: fraudCheckerBd.nonce,
				phone: phone
			}
		})
			.done(function (response) {
				if (response && response.success && response.data) {
					setStatus($status, '', '');
					renderResults($results, response.data);
					$refreshBtn.show();
					$checkBtn.text(i18n.checkHistory || 'Check History');
				} else {
					var msg = (response && response.data && response.data.message) || i18n.error;
					setStatus($status, msg, 'error');
				}
			})
			.fail(function () {
				setStatus($status, i18n.error || 'Error', 'error');
			})
			.always(function () {
				$checkBtn.prop('disabled', false);
				$refreshBtn.prop('disabled', false);
			});
	}

	function openRatioModal(meta, $wrap) {
		var $modal = $('#fcbd-ratio-modal');
		if (!$modal.length) {
			return;
		}

		var $status = $modal.find('.fcbd-status');
		var $results = $modal.find('.fcbd-results');

		$modal.find('.fcbd-meta-order').text(meta.orderNumber || (i18n.na || '—'));
		$modal.find('.fcbd-meta-customer').text(meta.customer || (i18n.na || '—'));
		$modal.find('.fcbd-meta-phone').text(meta.phone || (i18n.na || '—'));
		$status.removeClass('is-error is-loading').text('');
		$results.hide().empty();
		$modal.show().attr('aria-hidden', 'false');
		$('body').addClass('fcbd-modal-open');

		setStatus($status, i18n.checking || 'Checking…', 'loading');

		$.ajax({
			url: fraudCheckerBd.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'fraud_checker_bd_check',
				nonce: fraudCheckerBd.nonce,
				phone: meta.phone
			}
		})
			.done(function (response) {
				if (response && response.success && response.data) {
					setStatus($status, '', '');
					renderModalResults($results, response.data);
					if ($wrap && $wrap.length) {
						updateListBadge($wrap, response.data);
					}
				} else {
					var msg = (response && response.data && response.data.message) || i18n.error;
					setStatus($status, msg, 'error');
				}
			})
			.fail(function () {
				setStatus($status, i18n.error || 'Error', 'error');
			});
	}

	function closeRatioModal() {
		var $modal = $('#fcbd-ratio-modal');
		$modal.hide().attr('aria-hidden', 'true');
		$('body').removeClass('fcbd-modal-open');
	}

	$(document).on('click', '#fcbd-check-btn', function (e) {
		e.preventDefault();
		requestCheck($(this).closest('.fcbd-metabox'), 'fraud_checker_bd_check');
	});

	$(document).on('click', '#fcbd-refresh-btn', function (e) {
		e.preventDefault();
		requestCheck($(this).closest('.fcbd-metabox'), 'fraud_checker_bd_refresh');
	});

	$(document).on('click', '.fcbd-ratio-btn', function (e) {
		e.preventDefault();
		var $btn = $(this);
		if ($btn.prop('disabled')) {
			return;
		}
		var $wrap = $btn.closest('.fcbd-list-ratio');
		var phone = $.trim(String($wrap.data('phone') || ''));
		if (!phone) {
			window.alert(i18n.noPhone || 'No valid phone number on this order.');
			return;
		}
		openRatioModal(
			{
				phone: phone,
				orderNumber: String($wrap.data('order-number') || ''),
				customer: String($wrap.data('customer') || '')
			},
			$wrap
		);
	});

	$(document).on('click', '.fcbd-ratio-modal__close, .fcbd-ratio-modal__close-btn, .fcbd-ratio-modal__backdrop', function (e) {
		e.preventDefault();
		closeRatioModal();
	});

	$(document).on('keydown', function (e) {
		if (e.key === 'Escape' && $('#fcbd-ratio-modal').is(':visible')) {
			closeRatioModal();
		}
	});
})(jQuery);
