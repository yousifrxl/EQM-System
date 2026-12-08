// Photo picker with previews. The server checks type and size again (NFR-03).
document.querySelectorAll('[data-photo-upload]').forEach((root) => {
    const input = root.querySelector('input[type=file]');
    const previews = root.querySelector('[data-photo-previews]');
    const error = root.querySelector('[data-photo-error]');
    const zone = root.querySelector('.dropzone');
    const maxFiles = Number(root.dataset.maxFiles);
    const maxBytes = Number(root.dataset.maxBytes);
    let chosen = [];

    const render = () => {
        const transfer = new DataTransfer();
        chosen.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;

        previews.querySelectorAll('img').forEach((image) => URL.revokeObjectURL(image.src));
        previews.replaceChildren(...chosen.map((file, index) => {
            const figure = document.createElement('figure');
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = file.name;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-sm btn-quiet';
            remove.textContent = 'Remove';
            remove.setAttribute('aria-label', `Remove ${file.name}`);
            remove.addEventListener('click', () => {
                chosen.splice(index, 1);
                render();
            });
            figure.append(image, remove);
            return figure;
        }));
    };

    input.addEventListener('change', () => {
        const problems = new Set();
        [...input.files].forEach((file) => {
            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                problems.add(`${file.name} is not a JPG or PNG image.`);
            } else if (file.size > maxBytes) {
                problems.add(`${file.name} is larger than 5 MB.`);
            } else if (chosen.length >= maxFiles) {
                problems.add(`Attach at most ${maxFiles} photos.`);
            } else {
                chosen.push(file);
            }
        });
        error.textContent = [...problems].join(' ');
        render();
    });

    ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, () => zone.classList.add('over')));
    ['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, () => zone.classList.remove('over')));
});

// Warn when the chosen device already has an open request.
const device = document.querySelector('[data-already-reported]');
if (device) {
    const open = JSON.parse(device.dataset.alreadyReported);
    const notice = document.getElementById('already-reported');
    const update = () => {
        notice.hidden = !open[device.value];
        notice.querySelector('strong').textContent = open[device.value] ?? '';
    };
    device.addEventListener('change', update);
    update();
}
