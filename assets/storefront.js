(function () {
	'use strict';
	const section = document.getElementById('inquiry');
	if (!section || typeof HTMLDialogElement === 'undefined') return;

	const dialog = document.createElement('dialog');
	dialog.className = 'sage-dialog';
	dialog.setAttribute('aria-labelledby', 'inquiry-title');
	document.body.appendChild(dialog);
	dialog.appendChild(section);
	const close = section.querySelector('.sage-close');
	close.hidden = false;
	const subject = section.querySelector('[name="cat_id"]');
	let opener;

	document.querySelectorAll('.sage-inquire').forEach(function (link) {
		link.addEventListener('click', function (event) {
			event.preventDefault();
			opener = link;
			subject.value = link.dataset.catId;
			dialog.showModal();
			section.querySelector('[name="sender_name"]').focus();
		});
	});

	close.addEventListener('click', function () { dialog.close(); });
	dialog.addEventListener('click', function (event) {
		if (event.target === dialog) {
			const bounds = dialog.getBoundingClientRect();
			if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
		}
	});
	dialog.addEventListener('close', function () {
		if (opener) opener.focus();
	});
})();
