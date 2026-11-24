const gallery = document.querySelector('[data-gallery]');
if (gallery) {
    const photos = [...gallery.querySelectorAll('[data-photo]')];
    const dialog = gallery.querySelector('dialog');
    const lightboxImage = dialog.querySelector('img');
    const lightboxCaption = dialog.querySelector('p');
    let lastPhoto;

    gallery.querySelectorAll('[data-filter]').forEach(filter => filter.addEventListener('click', () => {
        gallery.querySelectorAll('[data-filter]').forEach(button => button.setAttribute('aria-pressed', String(button === filter)));
        photos.forEach(photo => { photo.hidden = filter.dataset.filter !== 'todas' && photo.dataset.category !== filter.dataset.filter; });
        const visible = photos.filter(photo => !photo.hidden);
        gallery.querySelector('.gallery-grid').dataset.photoCount = visible.length;
        gallery.querySelector('[data-gallery-empty]').hidden = visible.length > 0;
        visible.forEach((photo, index) => photo.classList.toggle('gallery-photo-featured', index === 0));
    }));

    photos.forEach(photo => photo.addEventListener('click', () => {
        lastPhoto = photo;
        lightboxImage.src = photo.dataset.src;
        lightboxImage.alt = photo.querySelector('img').alt;
        lightboxCaption.textContent = photo.dataset.caption;
        dialog.showModal();
    }));
    dialog.querySelector('.lightbox-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => lastPhoto?.focus());
}
