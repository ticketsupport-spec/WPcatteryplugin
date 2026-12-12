(function ($) {
	'use strict';
	const role = $('#sage-role');
	const status = $('#sage-status');
	if (role.length && status.length) {
		let kittenStatus = role.val() === 'kitten' ? status.val() : 'available';
		role.on('change', function () {
			const isParent = role.val() === 'mother' || role.val() === 'father';
			if (isParent) {
				if (!status.prop('disabled')) {
					kittenStatus = status.val();
				}
				status.val('unavailable').prop('disabled', true);
			} else {
				status.prop('disabled', false).val(kittenStatus);
			}
			$('[data-sage-parent-status]').prop('hidden', !isParent);
			$('[data-sage-kitten-field]').prop('hidden', isParent).find('input').prop('disabled', isParent);
		}).trigger('change');
	}
	$('[data-sage-media]').each(function () {
		const container = $(this);
		container.find('[data-choose]').on('click', function () {
			const frame = wp.media({
				title: 'Choose a cattery image',
				library: { type: 'image' },
				multiple: false,
				button: { text: 'Use image' }
			});
			frame.on('select', function () {
				const image = frame.state().get('selection').first().toJSON();
				container.find('input').val(image.id);
				const preview = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
				container.find('[data-preview]').empty().append($('<img>', { src: preview, alt: '', width: 150 }));
			});
			frame.open();
		});
		container.find('[data-remove]').on('click', function () {
			container.find('input').val(0);
			container.find('[data-preview]').empty();
		});
	});
	$('[data-sage-details]').each(function () {
		const container = $(this);
		container.on('click', '[data-sage-detail-add]', function () {
			const row = container.find('[data-sage-detail-row]').first().clone();
			row.find('input').val('');
			container.find('[data-sage-detail-rows]').append(row);
			row.find('input').first().trigger('focus');
		});
		container.on('click', '[data-sage-detail-remove]', function () {
			const row = $(this).closest('[data-sage-detail-row]');
			if (container.find('[data-sage-detail-row]').length === 1) {
				row.find('input').val('');
			} else {
				row.remove();
			}
		});
	});
})(jQuery);
