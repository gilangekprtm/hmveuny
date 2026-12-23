import Toastify from 'toastify-js';
import { upload } from '@vercel/blob/client';

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const revealElements = document.querySelectorAll('[data-reveal]');

const menus = document.querySelectorAll('[data-nav-menu]');

menus.forEach((menu) => {
	menu.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && menu.open) {
			menu.open = false;
			menu.querySelector('summary').focus();
		}
	});
	menu.addEventListener('focusout', (event) => {
		if (event.relatedTarget && !menu.contains(event.relatedTarget)) menu.open = false;
	});
	document.addEventListener('click', (event) => {
		if (!menu.contains(event.target) || event.target.closest('a')) menu.open = false;
	});
});

document.querySelectorAll('[data-unit-search]').forEach((search) => {
	const input = search.querySelector('input');
	const results = document.getElementById(input.getAttribute('aria-controls'));
	const links = [...results.querySelectorAll('a')];
	const dropdown = results.hidden;

	if (dropdown) {
		search.classList.add('lg:block');
	} else {
		input.hidden = false;
	}

	function filterUnits() {
		const query = input.value.trim().toLowerCase();
		links.forEach((link) => {
			link.hidden = !link.textContent.toLowerCase().includes(query);
		});
		results.querySelector('[role="status"]').hidden = links.some((link) => !link.hidden);
		results.hidden = false;
	}

	input.addEventListener('input', filterUnits);
	input.addEventListener('focus', filterUnits);
	input.addEventListener('click', filterUnits);
	input.addEventListener('keydown', (event) => {
		if (event.key === 'Enter' || event.key === 'ArrowDown') {
			event.preventDefault();
			filterUnits();
			const match = links.find((link) => !link.hidden);
			if (event.key === 'Enter') match?.click();
			else match?.focus();
		}
	});

	if (dropdown) {
		search.addEventListener('focusout', (event) => {
			if (!search.contains(event.relatedTarget)) results.hidden = true;
		});
		search.addEventListener('keydown', (event) => {
			if (event.key === 'Escape') {
				input.focus();
				results.hidden = true;
			}
		});
	}
});

document.querySelectorAll('[data-unit-gallery]').forEach((gallery) => {
	const list = gallery.querySelector('.unit-list');
	if (!list) return;

	const controls = gallery.querySelector('[data-unit-controls]');
	const [previous, next] = controls.querySelectorAll('button');

	function updateControls() {
		const end = list.scrollWidth - list.clientWidth;
		controls.hidden = end < 2;
		previous.disabled = list.scrollLeft < 2;
		next.disabled = list.scrollLeft >= end - 2;
	}

	function move(direction) {
		const step = list.firstElementChild.offsetWidth + parseFloat(getComputedStyle(list).columnGap);
		list.scrollBy({ left: direction * step, behavior: prefersReducedMotion ? 'instant' : 'smooth' });
	}

	previous.addEventListener('click', () => move(-1));
	next.addEventListener('click', () => move(1));
	list.addEventListener('scroll', updateControls, { passive: true });
	window.addEventListener('resize', updateControls);
	updateControls();
});

if (revealElements.length && 'IntersectionObserver' in window && !prefersReducedMotion) {
	document.documentElement.classList.add('has-scroll-reveal');

	const revealObserver = new IntersectionObserver((entries, observer) => {
		entries.forEach((entry) => {
			if (!entry.isIntersecting) return;

			entry.target.classList.add('is-visible');
			observer.unobserve(entry.target);
		});
	}, {
		threshold: 0.12,
		rootMargin: '0px 0px -40px 0px',
	});

	revealElements.forEach((element) => revealObserver.observe(element));
}

document.querySelectorAll('[data-toast-messages] [data-toast-type]').forEach((message) => {
	const type = message.dataset.toastType;
	const text = message.textContent.trim();

	if (!text) return;

	Toastify({
		text,
		className: `hmve-toast hmve-toast--${type}`,
		duration: 5000,
		gravity: 'top',
		position: 'right',
		offset: { x: 20, y: 20 },
		close: true,
		stopOnFocus: true,
		escapeMarkup: true,
		ariaLive: type === 'error' ? 'assertive' : 'polite',
	}).showToast();
});

document.querySelectorAll('[data-photo-gallery]').forEach((gallery) => {
	const dialog = gallery.querySelector('dialog');
	if (!dialog?.showModal) return;

	const photos = [...gallery.querySelectorAll('[data-gallery-photo]')];
	const image = dialog.querySelector('img');
	const position = dialog.querySelector('[data-position]');
	let current = 0;

	function show(index) {
		current = (index + photos.length) % photos.length;
		image.src = photos[current].href;
		image.alt = photos[current].querySelector('img').alt;
		position.textContent = `${current + 1} / ${photos.length}`;
	}

	photos.forEach((link, index) => {
		link.addEventListener('click', (event) => {
			if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
			event.preventDefault();
			show(index);
			dialog.showModal();
		});
	});
	dialog.querySelector('[data-previous]')?.addEventListener('click', () => show(current - 1));
	dialog.querySelector('[data-next]')?.addEventListener('click', () => show(current + 1));
	dialog.addEventListener('keydown', (event) => {
		if (event.key === 'ArrowLeft') show(current - 1);
		if (event.key === 'ArrowRight') show(current + 1);
	});
});

document.querySelectorAll('[data-cabinet-groups]').forEach((list) => {
	const add = list.querySelector('[data-add-group]');
	const groups = () => list.querySelectorAll('[data-cabinet-group]');
	const template = list.querySelector('[data-cabinet-group]').cloneNode(true);
	let nextIndex = groups().length;

	function updateButtons() {
		const onlyGroup = groups().length === 1;
		list.querySelectorAll('[data-remove-group]').forEach((button) => {
			button.hidden = onlyGroup;
		});
	}

	add.hidden = false;
	updateButtons();
	add.addEventListener('click', () => {
		const group = template.cloneNode(true);
		group.querySelectorAll('[name]').forEach((field) => {
			field.name = field.name.replace(/\[\d+\]/, `[${nextIndex}]`);
			field.defaultValue = '';
			field.value = '';
		});
		nextIndex++;
		add.before(group);
		updateButtons();
		group.querySelector('input').focus();
	});
	list.addEventListener('click', (event) => {
		if (!event.target.closest('[data-remove-group]')) return;
		event.target.closest('[data-cabinet-group]').remove();
		updateButtons();
		add.focus();
	});
});

document.querySelectorAll('[data-documentation]').forEach((group) => {
	const input = group.querySelector('input[type="file"]');
	const previews = group.querySelector('[data-previews]');
	const template = group.querySelector('template');
	const limit = Number(input.dataset.limit);
	let files = [];

	function checkCount() {
		const kept = group.querySelectorAll('input[type="checkbox"]:not(:checked)').length;
		input.setCustomValidity(kept + files.length > limit ? `Maksimal ${limit} foto dokumentasi per publikasi.` : '');
	}

	function render() {
		const transfer = new DataTransfer();
		previews.querySelectorAll('img').forEach((image) => URL.revokeObjectURL(image.src));
		previews.replaceChildren();
		files.forEach((file, index) => {
			transfer.items.add(file);
			const item = template.content.cloneNode(true);
			const image = item.querySelector('img');
			image.src = URL.createObjectURL(file);
			image.alt = file.name;
			const cancel = item.querySelector('button');
			cancel.setAttribute('aria-label', `Batalkan unggahan ${file.name}`);
			cancel.addEventListener('click', () => {
				files.splice(index, 1);
				render();
			});
			previews.append(item);
		});
		input.files = transfer.files;
		checkCount();
	}

	input.addEventListener('change', () => {
		files.push(...input.files);
		render();
		input.reportValidity();
	});
	group.addEventListener('change', checkCount);
});

const maxImageDimension = 1920;
const imageQuality = 0.82;

async function compressImage(file) {
	if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
		throw new Error('Pilih foto berformat JPEG, PNG, atau WebP.');
	}

	if (typeof createImageBitmap !== 'function') {
		throw new Error('Browser ini tidak mendukung kompresi foto. Coba gunakan browser versi terbaru.');
	}

	const image = await createImageBitmap(file);

	try {
		const scale = Math.min(1, maxImageDimension / Math.max(image.width, image.height));
		const width = Math.max(1, Math.round(image.width * scale));
		const height = Math.max(1, Math.round(image.height * scale));
		const canvas = document.createElement('canvas');

		canvas.width = width;
		canvas.height = height;

		const context = canvas.getContext('2d');

		if (!context) {
			throw new Error('Browser tidak dapat memproses foto ini.');
		}

		context.drawImage(image, 0, 0, width, height);

		const compressed = await new Promise((resolve) => {
			canvas.toBlob(resolve, 'image/webp', imageQuality);
		});

		if (!compressed || compressed.type !== 'image/webp') {
			throw new Error('Browser gagal mengompresi foto ke WebP.');
		}

		if (scale === 1 && compressed.size >= file.size) {
			return file;
		}

		const filename = `${file.name.replace(/\.[^.]+$/, '')}.webp`;

		return new File([compressed], filename, {
			type: 'image/webp',
			lastModified: file.lastModified,
		});
	} finally {
		image.close();
	}
}

document.querySelectorAll('form[data-blob-upload]').forEach((form) => {
	form.addEventListener('submit', async (event) => {
		if (form.dataset.uploadReady === 'true') {
			return;
		}

		const uploads = [...form.querySelectorAll('input[type="file"][data-blob-folder]')]
			.filter((input) => input.files.length);

		if (!uploads.length) {
			return;
		}

		event.preventDefault();
		if (form.inert) return;
		form.inert = true;

		const submitButtons = [...form.querySelectorAll('button[type="submit"]')];
		submitButtons.forEach((button) => {
			button.disabled = true;
			button.dataset.originalLabel = button.textContent;
			button.textContent = 'Mengompresi foto...';
		});

		try {
			const prepared = new Map();
			for (const input of uploads) {
				const transfer = new DataTransfer();
				const maxSize = input.dataset.blobFolder === 'hero' ? 10 : 5;
				for (const file of input.files) {
					const compressedFile = await compressImage(file);
					if (compressedFile.size > maxSize * 1024 * 1024) {
						throw new Error(`Ukuran foto setelah dikompresi masih melebihi ${maxSize} MB.`);
					}
					transfer.items.add(compressedFile);
				}
				prepared.set(input, transfer.files);
			}

			if (form.dataset.blobUpload === 'true') {
				const urls = document.createDocumentFragment();
				submitButtons.forEach((button) => {
					button.textContent = 'Mengunggah foto...';
				});
				for (const [input, files] of prepared) {
					for (const file of files) {
						const safeName = file.name.replace(/[^A-Za-z0-9._-]/g, '-');
						const blob = await upload(`uploads/${input.dataset.blobFolder}/${Date.now()}-${safeName}`, file, {
							access: 'public',
							handleUploadUrl: '/api/blob-upload',
						});
						const url = document.createElement('input');
						url.type = 'hidden';
						url.name = input.dataset.urlField || 'foto_url';
						url.value = blob.url;
						urls.append(url);
					}
				}
				form.append(urls);
				uploads.forEach((input) => { input.disabled = true; });
			} else {
				for (const [input, files] of prepared) input.files = files;
			}

			form.dataset.uploadReady = 'true';
			form.inert = false;
			form.requestSubmit();
		} catch (error) {
			form.inert = false;
			Toastify({
				text: error instanceof Error ? error.message : 'Gagal mengunggah gambar. Silakan coba lagi.',
				className: 'hmve-toast hmve-toast--error',
				duration: 6000,
				gravity: 'top',
				position: 'right',
				close: true,
				escapeMarkup: true,
				ariaLive: 'assertive',
			}).showToast();

			submitButtons.forEach((button) => {
				button.disabled = false;
				button.textContent = button.dataset.originalLabel;
				delete button.dataset.originalLabel;
			});
		}
	});
});
