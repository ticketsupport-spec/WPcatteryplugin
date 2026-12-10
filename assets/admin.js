(function ($) {
	'use strict';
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
})(jQuery);
